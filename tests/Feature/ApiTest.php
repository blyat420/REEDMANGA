<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\Genre;
use App\Models\HomeItem;
use App\Models\Manga;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_manga_index_lists_only_public_titles_with_pagination(): void
    {
        Manga::factory()->count(3)->create();
        Manga::factory()->draft()->create(['title' => 'Secret Draft']);

        $res = $this->getJson('/api/v1/manga')->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure(['data' => [['slug', 'title', 'alternative_titles', 'publication_status' => ['value', 'label'], 'images' => ['cover', 'banner', 'card'], 'fallback', 'url']], 'links', 'meta', 'filters', 'sorts']);
        $this->assertStringNotContainsString('Secret Draft', $res->getContent());
    }

    public function test_manga_index_filters_slugs_and_per_page_clamp(): void
    {
        $g = Genre::factory()->create(['slug' => 'action', 'name' => 'Action']);
        $a = Manga::factory()->create(['title' => 'Aaa']);
        $b = Manga::factory()->create(['title' => 'Bbb']);
        $a->genres()->attach($g);
        Manga::factory()->count(60)->create();

        $this->getJson('/api/v1/manga?genre=action')->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', $a->slug);
        $this->getJson('/api/v1/manga?slugs='.$a->slug.','.$b->slug.',bad%20slug,../x')->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/manga?per_page=1000')->assertJsonPath('meta.per_page', 48);
        $this->getJson('/api/v1/manga?per_page=-5')->assertJsonPath('meta.per_page', 1);
    }

    public function test_manga_show_never_exposes_internal_fields(): void
    {
        $manga = Manga::factory()->create(['metadata_notes' => 'internal only note']);
        $json = $this->getJson('/api/v1/manga/'.$manga->slug)->assertOk()->assertJsonPath('data.slug', $manga->slug)->getContent();
        foreach (['internal only note', 'created_by', 'updated_by', 'metadata_notes', 'deleted_at'] as $hidden) {
            $this->assertStringNotContainsString($hidden, $json);
        }
    }

    public function test_hidden_manga_and_chapters_return_json_404(): void
    {
        $draft = Manga::factory()->draft()->create();
        $this->getJson('/api/v1/manga/'.$draft->slug)->assertNotFound()->assertJson(['message' => 'Manga not found.']);
        $this->get('/api/v1/manga/'.$draft->slug)->assertNotFound()->assertHeader('Content-Type', 'application/json');

        $manga = Manga::factory()->create();
        Chapter::factory()->for($manga)->create(['number' => 1]);
        Chapter::factory()->for($manga)->draft()->create(['number' => 2]);
        $this->getJson("/api/v1/manga/{$manga->slug}/chapters")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.number', '1');
        $this->getJson("/api/v1/manga/{$manga->slug}/chapters/2")->assertNotFound();
    }

    public function test_genres_and_home_endpoints(): void
    {
        $g = Genre::factory()->create(['slug' => 'drama', 'name' => 'Drama']);
        $m = Manga::factory()->create();
        $m->genres()->attach($g);
        HomeItem::create(['section' => 'hero', 'manga_id' => $m->id, 'position' => 1, 'is_active' => true]);

        $this->getJson('/api/v1/genres')->assertOk()->assertJsonPath('data.0.slug', 'drama');
        $this->getJson('/api/v1/genres/drama/manga')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/genres/missing/manga')->assertNotFound();
        $this->getJson('/api/v1/home')->assertOk()->assertJsonPath('hero.0.manga.slug', $m->slug)
            ->assertJsonPath('editors_picks', []);
    }

    public function test_api_is_read_only(): void
    {
        $this->postJson('/api/v1/manga', ['title' => 'x'])->assertStatus(405);
        $this->deleteJson('/api/v1/manga/anything')->assertStatus(405);
    }
}
