<?php

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\Chapter;
use App\Models\Genre;
use App\Models\Manga;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MangaManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = User::factory()->superAdmin()->create();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Sample Series', 'slug' => '', 'alternative_titles_text' => "Alt One\n\nAlt Two\nAlt One",
            'synopsis' => 'A synopsis.', 'author' => '', 'artist' => '', 'format' => 'Webtoon', 'release_year' => '',
            'status' => 'draft', 'publication_status' => 'unknown', 'metadata_source' => '', 'metadata_verification_status' => 'unverified',
        ], $overrides);
    }

    public function test_create_manga_with_generated_slug_genres_and_images(): void
    {
        $genres = Genre::factory()->count(2)->create();

        $response = $this->actingAs($this->admin)->post('/admin/manga', $this->payload([
            'genres' => $genres->pluck('id')->all(),
            'cover' => $this->fixtureUpload('cover.jpg', '../../evil name.php.jpg'),
            'banner' => $this->fixtureUpload('banner.png'),
        ]));

        $manga = Manga::firstOrFail();
        $response->assertRedirect(route('admin.manga.show', $manga));
        $this->assertSame('sample-series', $manga->slug);
        $this->assertSame(['Alt One', 'Alt Two'], $manga->alternative_titles);
        $this->assertSame(2, $manga->genres()->count());
        $this->assertNull($manga->author, 'empty author must stay empty, not invented');
        $this->assertSame($this->admin->id, $manga->created_by);

        // Generated file names, extension from the detected type, inside the manga's folder.
        $this->assertMatchesRegularExpression('#^manga/'.$manga->id.'/cover/[0-9a-f-]{36}\.jpg$#', $manga->cover_image);
        $this->assertMatchesRegularExpression('#^manga/'.$manga->id.'/banner/[0-9a-f-]{36}\.png$#', $manga->banner_image);
        Storage::disk('public')->assertExists([$manga->cover_image, $manga->banner_image]);
        $this->assertSame(1, ActivityLog::where('action', 'manga.created')->count());
    }

    public function test_slug_is_unique_including_trashed_manga(): void
    {
        $old = Manga::factory()->create(['title' => 'Sample Series', 'slug' => 'sample-series']);
        $old->delete();

        $this->actingAs($this->admin)->post('/admin/manga', $this->payload());
        $this->assertSame('sample-series-2', Manga::latest('id')->first()->slug);

        $this->actingAs($this->admin)->post('/admin/manga', $this->payload(['slug' => 'sample-series']))->assertSessionHasErrors('slug');
        $this->actingAs($this->admin)->post('/admin/manga', $this->payload(['slug' => 'Bad Slug!']))->assertSessionHasErrors('slug');
    }

    public function test_validation_rejects_bad_input(): void
    {
        $this->actingAs($this->admin)->post('/admin/manga', $this->payload([
            'title' => '', 'status' => 'live', 'publication_status' => 'maybe', 'release_year' => '1500',
            'metadata_source' => 'javascript:alert(1)', 'genres' => [999],
        ]))->assertSessionHasErrors(['title', 'status', 'publication_status', 'release_year', 'metadata_source', 'genres.0']);
        $this->assertSame(0, Manga::count());
    }

    public function test_upload_rejects_non_images_and_oversized_dimensions(): void
    {
        $this->actingAs($this->admin)->post('/admin/manga', $this->payload(['cover' => $this->fixtureUpload('not-an-image.png')]))->assertSessionHasErrors('cover');
        $this->actingAs($this->admin)->post('/admin/manga', $this->payload(['cover' => $this->fixtureUpload('notes.txt')]))->assertSessionHasErrors('cover');
        $this->actingAs($this->admin)->post('/admin/manga', $this->payload(['banner' => $this->fixtureUpload('too-wide.png')]))->assertSessionHasErrors('banner');
        $this->assertSame(0, Manga::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_replacing_and_removing_images_deletes_old_files(): void
    {
        $this->actingAs($this->admin)->post('/admin/manga', $this->payload(['cover' => $this->fixtureUpload('cover.jpg')]));
        $manga = Manga::firstOrFail();
        $first = $manga->cover_image;

        $this->actingAs($this->admin)->put("/admin/manga/{$manga->id}", $this->payload(['slug' => $manga->slug, 'cover' => $this->fixtureUpload('page-01.png')]));
        $second = $manga->fresh()->cover_image;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        $this->actingAs($this->admin)->put("/admin/manga/{$manga->id}", $this->payload(['slug' => $manga->slug, 'remove_cover' => '1']));
        $this->assertNull($manga->fresh()->cover_image);
        Storage::disk('public')->assertMissing($second);
    }

    public function test_publishing_sets_published_at_once(): void
    {
        $manga = Manga::factory()->draft()->create();
        $this->actingAs($this->admin)->put("/admin/manga/{$manga->id}", $this->payload(['title' => $manga->title, 'slug' => $manga->slug, 'status' => 'published']));
        $manga->refresh();
        $this->assertNotNull($manga->published_at);
        $this->get('/manga/'.$manga->slug)->assertOk();
        $this->assertSame(1, ActivityLog::where('action', 'manga.published')->count());
    }

    public function test_trash_restore_and_permanent_delete(): void
    {
        $this->actingAs($this->admin)->post('/admin/manga', $this->payload(['status' => 'published', 'cover' => $this->fixtureUpload('cover.jpg')]));
        $manga = Manga::firstOrFail();
        $chapter = Chapter::factory()->for($manga)->create(['number' => 1]);

        $this->actingAs($this->admin)->delete("/admin/manga/{$manga->id}");
        $this->assertSoftDeleted($manga);
        $this->get('/manga/'.$manga->slug)->assertNotFound();
        Storage::disk('public')->assertExists($manga->cover_image); // kept so it can be restored

        $this->actingAs($this->admin)->post("/admin/manga/{$manga->id}/restore")->assertRedirect();
        $this->assertNotSoftDeleted($manga);

        $manga->delete();
        $this->actingAs($this->admin)->delete("/admin/manga/{$manga->id}/force", ['confirm_title' => 'wrong'])->assertSessionHasErrors('confirm_title');
        $this->assertSoftDeleted($manga);

        $this->actingAs($this->admin)->delete("/admin/manga/{$manga->id}/force", ['confirm_title' => $manga->title])->assertRedirect(route('admin.manga.trash'));
        $this->assertDatabaseMissing('manga', ['id' => $manga->id]);
        $this->assertDatabaseMissing('chapters', ['id' => $chapter->id]);
        Storage::disk('public')->assertMissing($manga->cover_image);
    }

    public function test_admin_list_filters(): void
    {
        Manga::factory()->create(['title' => 'Visible One']);
        Manga::factory()->draft()->create(['title' => 'Hidden Draft']);
        $this->actingAs($this->admin)->get('/admin/manga?status=draft')->assertSee('Hidden Draft')->assertDontSee('Visible One');
        $this->actingAs($this->admin)->get('/admin/manga?q=visible')->assertSee('Visible One')->assertDontSee('Hidden Draft');
        $this->actingAs($this->admin)->get('/admin/manga?status=bogus')->assertSessionHasErrors('status');
    }
}
