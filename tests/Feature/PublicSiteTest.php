<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\Genre;
use App\Models\HomeItem;
use App\Models\Manga;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_public_page_renders_with_the_seeded_catalog(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['/', '/manga', '/popular', '/genres', '/genres/fantasy', '/bookmarks', '/premium', '/help', '/terms', '/privacy', '/community', '/login', '/register'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/manga/omniscient-readers-viewpoint')->assertOk()->assertSee("Omniscient Reader's Viewpoint");
        $this->get('/manga/attack-on-titan')->assertOk()->assertSee('Hajime Isayama')->assertSee('Completed');
        $this->get('/manga?q='.urlencode('進撃の巨人'))->assertSee('Attack on Titan');
        // Every seeded title is public: the 10 from the prototype plus the 10 top titles of 2025 added on 20 Dec 2026.
        $this->assertSame(20, \App\Models\Manga::published()->count());
        $this->get('/manga/one-piece')->assertOk()->assertSee('Eiichiro Oda');
        $this->get('/manga/miraes-antique-shop')->assertOk()->assertSee('Gu Ah-jin');
        $this->get('/manga?q='.urlencode('검술명가 막내아들'))->assertSee("The Swordmaster&#039;s Son", false);
        $this->get('/genres/sports')->assertOk()->assertSee('Blue Lock')->assertSee('Blue Box');
        $this->get('/manga/shokunin-unverified')->assertNotFound();

        // The seeder copies a cover for every title onto the public disk.
        $withCover = Manga::whereNotNull('cover_image')->pluck('cover_image', 'slug');
        $this->assertCount(20, $withCover);
        $this->assertStringEndsWith('.png', $withCover['one-punch-man']); // the file keeps its real extension
        foreach ($withCover as $path) {
            \Illuminate\Support\Facades\Storage::disk('public')->assertExists($path);
        }
        $this->get('/manga/lookism')->assertSee($withCover['lookism'], false);
    }

    public function test_seeded_pages_contain_no_placeholder_or_invented_content(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['/', '/manga', '/popular', '/manga/the-world-after-the-fall', '/community', '/premium'] as $url) {
            $html = $this->get($url)->getContent();
            $this->assertStringNotContainsStringIgnoringCase('lorem ipsum', $html, $url);
            $this->assertStringNotContainsString('Author1', $html, $url);
            $this->assertStringNotContainsString('2 hours ago', $html, $url);
            $this->assertStringNotContainsString('reed123', $html, $url);
            $this->assertStringNotContainsStringIgnoringCase('redirecting to checkout', $html, $url);
        }
    }

    public function test_draft_scheduled_and_trashed_manga_are_hidden(): void
    {
        $draft = Manga::factory()->draft()->create();
        $scheduled = Manga::factory()->scheduled()->create();
        $trashed = Manga::factory()->create();
        $trashed->delete();
        $visible = Manga::factory()->create();

        $this->get('/manga/'.$draft->slug)->assertNotFound();
        $this->get('/manga/'.$scheduled->slug)->assertNotFound();
        $this->get('/manga/'.$trashed->slug)->assertNotFound();
        $this->get('/manga/'.$visible->slug)->assertOk();

        $this->get('/manga')->assertSee($visible->title)->assertDontSee($draft->title)->assertDontSee($scheduled->title)->assertDontSee($trashed->title);
    }

    public function test_catalog_search_matches_alternative_titles_and_filters(): void
    {
        $g = Genre::factory()->create(['name' => 'Fantasy', 'slug' => 'fantasy']);
        $a = Manga::factory()->create(['title' => 'Alpha Story', 'alternative_titles' => ['Original Alpha'], 'publication_status' => 'completed']);
        $b = Manga::factory()->create(['title' => 'Beta Story', 'publication_status' => 'ongoing']);
        $a->genres()->attach($g);

        $this->get('/manga?q=original%20alpha')->assertSee('Alpha Story')->assertDontSee('Beta Story');
        $this->get('/manga?genre=fantasy')->assertSee('Alpha Story')->assertDontSee('Beta Story');
        $this->get('/manga?status=ongoing')->assertSee('Beta Story')->assertDontSee('Alpha Story');
        $this->get('/manga?q=nothing-matches-this')->assertOk()->assertSee('No manga match these filters')
            ->assertSee('or remove a filter.')->assertDontSee('@else');
        // Invalid filter values fall back to defaults instead of erroring.
        $this->get('/manga?sort=DROP%20TABLE&status=bogus&genre=../../etc')->assertOk();
        $this->get('/manga?q=%25')->assertOk()->assertDontSee('Alpha Story');
    }

    public function test_search_handles_non_latin_titles_and_wildcards(): void
    {
        Manga::factory()->create(['title' => 'Korean Series', 'alternative_titles' => ['전지적 독자 시점', 'ORV']]);
        Manga::factory()->create(['title' => 'Japanese Series', 'alternative_titles' => ['ワンパンマン']]);
        Manga::factory()->create(['title' => '100% Real_Title']);

        $this->get('/manga?q='.urlencode('전지적'))->assertSee('Korean Series')->assertDontSee('Japanese Series');
        $this->get('/manga?q='.urlencode('ワンパン'))->assertSee('Japanese Series')->assertDontSee('Korean Series');
        $this->getJson('/api/v1/manga?q='.urlencode('독자'))->assertJsonCount(1, 'data');
        // % and _ are matched literally, not as wildcards.
        $this->get('/manga?q='.urlencode('_'))->assertSee('100% Real_Title')->assertDontSee('Korean Series')->assertDontSee('Japanese Series');
        $this->get('/manga?q='.urlencode('0% r'))->assertSee('100% Real_Title');
        $this->get('/manga?q='.urlencode('%'))->assertSee('100% Real_Title')->assertDontSee('Korean Series');
    }

    public function test_unknown_genre_returns_404_with_suggestions(): void
    {
        Genre::factory()->create(['name' => 'Action', 'slug' => 'action']);
        $this->get('/genres/not-real')->assertNotFound()->assertSee('There is no');
    }

    public function test_reader_shows_only_published_chapters_with_prev_and_next(): void
    {
        $manga = Manga::factory()->create();
        Chapter::factory()->for($manga)->create(['number' => 1]);
        Chapter::factory()->for($manga)->create(['number' => 2]);
        Chapter::factory()->for($manga)->draft()->create(['number' => 3]);
        Chapter::factory()->for($manga)->create(['number' => 4]);

        $this->get("/manga/{$manga->slug}/chapter/2")->assertOk()
            ->assertSee("/manga/{$manga->slug}/chapter/1", false)
            ->assertSee("/manga/{$manga->slug}/chapter/4", false)
            ->assertDontSee("/manga/{$manga->slug}/chapter/3", false);
        $this->get("/manga/{$manga->slug}/chapter/3")->assertNotFound();
        $this->get("/manga/{$manga->slug}/chapter/99")->assertNotFound();
        $this->get("/manga/{$manga->slug}/chapter/abc")->assertNotFound();
        // A chapter without pages shows an honest notice, never substitute artwork.
        $this->get("/manga/{$manga->slug}/chapter/1")->assertSee("artwork hasn't been added yet", false);
    }

    public function test_decimal_chapter_numbers_work_in_urls(): void
    {
        $manga = Manga::factory()->create();
        Chapter::factory()->for($manga)->create(['number' => 12.5]);
        $this->get("/manga/{$manga->slug}/chapter/12.5")->assertOk()->assertSee('Chapter 12.5');
    }

    public function test_homepage_only_features_public_manga(): void
    {
        $public = Manga::factory()->create(['title' => 'Public Pick']);
        $draft = Manga::factory()->draft()->create(['title' => 'Draft Pick']);
        HomeItem::create(['section' => 'picks', 'manga_id' => $public->id, 'position' => 1, 'is_active' => true, 'blurb' => 'Shown blurb']);
        HomeItem::create(['section' => 'picks', 'manga_id' => $draft->id, 'position' => 2, 'is_active' => true, 'blurb' => 'Hidden blurb']);

        $this->get('/')->assertSee('Shown blurb')->assertDontSee('Hidden blurb');
    }

    public function test_popular_page_shows_no_invented_metrics(): void
    {
        $this->get('/popular')->assertOk()->assertSee("doesn't count views", false);
    }

    public function test_legacy_static_urls_redirect(): void
    {
        $this->get('/index.html')->assertRedirect('/');
        $this->get('/manga-list.html')->assertRedirect(route('catalog'));
        $this->get('/manga-detail.html?id=sl')->assertRedirect(route('manga.show', 'solo-leveling'));
        $this->get('/manga-detail.html?id=skn')->assertRedirect(route('manga.show', 'attack-on-titan'));
    }

    public function test_login_page_has_csrf_token_and_no_prefilled_credentials(): void
    {
        $html = $this->get('/login')->getContent();
        $this->assertStringContainsString('name="csrf-token"', $html);
        $this->assertStringNotContainsString('value="reed', $html);
    }
}
