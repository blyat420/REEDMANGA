<?php

namespace Tests\Feature\Admin;

use App\Models\Chapter;
use App\Models\Manga;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChapterManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Manga $manga;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = User::factory()->admin()->create();
        $this->manga = Manga::factory()->create();
    }

    private function newChapter(string $number = '1'): Chapter
    {
        $this->actingAs($this->admin)->post("/admin/manga/{$this->manga->id}/chapters", ['number' => $number, 'title' => 'First', 'status' => 'published']);

        return Chapter::where('manga_id', $this->manga->id)->where('number', $number)->firstOrFail();
    }

    private function upload(Chapter $chapter, array $files, bool $json = true)
    {
        $req = $this->actingAs($this->admin);

        return $json
            ? $req->postJson("/admin/chapters/{$chapter->id}/pages", ['pages' => $files])
            : $req->post("/admin/chapters/{$chapter->id}/pages", ['pages' => $files]);
    }

    public function test_new_chapter_always_starts_as_draft_and_is_hidden(): void
    {
        $chapter = $this->newChapter();
        $this->assertSame('draft', $chapter->status);
        $this->assertSame('chapter-1', $chapter->slug);
        $this->get("/manga/{$this->manga->slug}/chapter/1")->assertNotFound();
        $this->getJson("/api/v1/manga/{$this->manga->slug}/chapters")->assertJsonCount(0, 'data');
    }

    public function test_duplicate_and_invalid_numbers_are_rejected(): void
    {
        $this->newChapter('1');
        $this->actingAs($this->admin)->post("/admin/manga/{$this->manga->id}/chapters", ['number' => '1', 'status' => 'draft'])->assertSessionHasErrors('number');
        $this->actingAs($this->admin)->post("/admin/manga/{$this->manga->id}/chapters", ['number' => '1.234', 'status' => 'draft'])->assertSessionHasErrors('number');
        $this->actingAs($this->admin)->post("/admin/manga/{$this->manga->id}/chapters", ['number' => '-3', 'status' => 'draft'])->assertSessionHasErrors('number');
        // The same number is fine on another manga.
        $other = Manga::factory()->create();
        $this->actingAs($this->admin)->post("/admin/manga/{$other->id}/chapters", ['number' => '1', 'status' => 'draft'])->assertSessionHasNoErrors();
    }

    public function test_publishing_requires_at_least_one_page(): void
    {
        $chapter = $this->newChapter();
        $this->actingAs($this->admin)->post("/admin/chapters/{$chapter->id}/publish")->assertSessionHasErrors('status');
        $this->assertSame('draft', $chapter->fresh()->status);

        $this->actingAs($this->admin)->put("/admin/chapters/{$chapter->id}", ['number' => '1', 'status' => 'published'])->assertSessionHasErrors('status');
        $this->assertSame('draft', $chapter->fresh()->status);
    }

    public function test_pages_upload_in_natural_order_with_metadata(): void
    {
        $chapter = $this->newChapter();
        // Names without zero-padding: a plain string sort would put page-10 before page-2.
        $this->upload($chapter, [$this->fixtureUpload('page-10.webp'), $this->fixtureUpload('page-02.jpg', 'page-2.jpg'), $this->fixtureUpload('page-01.png', 'page-1.png')])
            ->assertOk()->assertJson(['message' => '3 pages uploaded.']);

        $pages = $chapter->pages()->get();
        $this->assertSame(['page-1.png', 'page-2.jpg', 'page-10.webp'], $pages->pluck('original_filename')->all());
        $this->assertSame([1, 2, 3], $pages->pluck('page_number')->all());
        $this->assertSame(480, $pages[0]->width);
        $this->assertSame(720, $pages[0]->height);
        $this->assertSame(3, $chapter->fresh()->page_count);
        foreach ($pages as $p) {
            $this->assertStringStartsWith("manga/{$this->manga->id}/chapters/{$chapter->id}/", $p->image_path);
            Storage::disk('public')->assertExists($p->image_path);
        }

        // A second upload is appended after the existing pages.
        $this->upload($chapter, [$this->fixtureUpload('cover.jpg')], json: false)->assertRedirect(route('admin.chapters.edit', $chapter));
        $this->assertSame(4, $chapter->pages()->max('page_number'));
    }

    public function test_invalid_page_files_are_rejected_and_nothing_is_stored(): void
    {
        $chapter = $this->newChapter();
        $this->upload($chapter, [$this->fixtureUpload('page-01.png'), $this->fixtureUpload('notes.txt')])->assertStatus(422);
        $this->upload($chapter, [$this->fixtureUpload('not-an-image.png')])->assertStatus(422);
        $this->upload($chapter, [$this->fixtureUpload('too-wide.png')])->assertStatus(422);
        $this->upload($chapter, [])->assertStatus(422);
        $this->assertSame(0, $chapter->pages()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_reorder_and_delete_pages(): void
    {
        $chapter = $this->newChapter();
        $this->upload($chapter, [$this->fixtureUpload('page-01.png'), $this->fixtureUpload('page-02.jpg'), $this->fixtureUpload('page-10.webp')]);
        [$a, $b, $c] = $chapter->pages()->pluck('id')->all();

        $this->actingAs($this->admin)->putJson("/admin/chapters/{$chapter->id}/pages/order", ['order' => [$c, $a, $b]])->assertOk();
        $this->assertSame([$c, $a, $b], $chapter->pages()->pluck('id')->all());

        // The order must list exactly this chapter's pages.
        $this->actingAs($this->admin)->putJson("/admin/chapters/{$chapter->id}/pages/order", ['order' => [$c, $a]])->assertStatus(422);
        $foreign = $this->newChapter('2');
        $this->upload($foreign, [$this->fixtureUpload('page-01.png')]);
        $foreignPage = $foreign->pages()->value('id');
        $this->actingAs($this->admin)->putJson("/admin/chapters/{$chapter->id}/pages/order", ['order' => [$c, $a, $foreignPage]])->assertStatus(422);

        $path = $chapter->pages()->whereKey($a)->value('image_path');
        $this->actingAs($this->admin)->delete("/admin/pages/{$a}")->assertRedirect();
        Storage::disk('public')->assertMissing($path);
        $this->assertSame([1, 2], $chapter->pages()->pluck('page_number')->all());
        $this->assertSame(2, $chapter->fresh()->page_count);
    }

    public function test_publish_then_read_with_pages_and_api(): void
    {
        $chapter = $this->newChapter();
        $this->upload($chapter, [$this->fixtureUpload('page-01.png'), $this->fixtureUpload('page-02.jpg')]);
        $this->actingAs($this->admin)->post("/admin/chapters/{$chapter->id}/publish")->assertSessionHasNoErrors();
        $this->assertSame('published', $chapter->fresh()->status);
        $this->assertNotNull($chapter->fresh()->published_at);

        $this->get("/manga/{$this->manga->slug}/chapter/1")->assertOk()->assertSee('page 1 of 2', false)->assertSee('/storage/manga/', false);
        $this->getJson("/api/v1/manga/{$this->manga->slug}/chapters/1")->assertOk()->assertJsonCount(2, 'data.pages')
            ->assertJsonPath('data.pages.0.page_number', 1);

        // Unpublish hides it again.
        $this->actingAs($this->admin)->post("/admin/chapters/{$chapter->id}/publish");
        $this->get("/manga/{$this->manga->slug}/chapter/1")->assertNotFound();
    }

    public function test_deleting_a_chapter_removes_its_files(): void
    {
        $chapter = $this->newChapter();
        $this->upload($chapter, [$this->fixtureUpload('page-01.png')]);
        $dir = $chapter->storageDirectory();
        $this->assertNotEmpty(Storage::disk('public')->allFiles($dir));

        $this->actingAs($this->admin)->delete("/admin/chapters/{$chapter->id}")->assertRedirect(route('admin.manga.chapters.index', $this->manga));
        $this->assertDatabaseMissing('chapters', ['id' => $chapter->id]);
        $this->assertDatabaseMissing('chapter_pages', ['chapter_id' => $chapter->id]);
        $this->assertSame([], Storage::disk('public')->allFiles($dir));
    }
}
