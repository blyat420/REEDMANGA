<?php

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\Genre;
use App\Models\HomeItem;
use App\Models\Manga;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_genre_crud_and_guarded_delete(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post('/admin/genres', ['name' => '  Slice   of Life ', 'slug' => ''])->assertRedirect();
        $genre = Genre::firstOrFail();
        $this->assertSame('Slice of Life', $genre->name);
        $this->assertSame('slice-of-life', $genre->slug);

        $this->actingAs($admin)->post('/admin/genres', ['name' => 'Slice of Life'])->assertSessionHasErrors('name');

        $manga = Manga::factory()->create();
        $manga->genres()->attach($genre);
        $this->actingAs($admin)->delete("/admin/genres/{$genre->id}")->assertSessionHasErrors('genre');
        $this->assertDatabaseHas('genres', ['id' => $genre->id]);

        $this->actingAs($admin)->delete("/admin/genres/{$genre->id}", ['confirm_detach' => '1'])->assertRedirect(route('admin.genres.index'));
        $this->assertDatabaseMissing('genres', ['id' => $genre->id]);
        $this->assertDatabaseHas('manga', ['id' => $manga->id]);
        $this->assertSame(0, $manga->genres()->count());
    }

    public function test_homepage_items_add_reorder_toggle_remove(): void
    {
        $admin = User::factory()->admin()->create();
        [$a, $b] = Manga::factory()->count(2)->create();

        $this->actingAs($admin)->post('/admin/homepage/items', ['section' => 'hero', 'manga_id' => $a->id])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/admin/homepage/items', ['section' => 'hero', 'manga_id' => $b->id, 'blurb' => 'Second'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/admin/homepage/items', ['section' => 'hero', 'manga_id' => $a->id])->assertSessionHasErrors('manga_id');
        $this->actingAs($admin)->post('/admin/homepage/items', ['section' => 'sidebar', 'manga_id' => $a->id])->assertSessionHasErrors('section');

        [$ia, $ib] = HomeItem::orderBy('position')->pluck('id')->all();
        $this->actingAs($admin)->putJson('/admin/homepage/items/order', ['section' => 'hero', 'order' => [$ib, $ia]])->assertOk();
        $this->assertSame([$ib, $ia], HomeItem::orderBy('position')->pluck('id')->all());
        $this->actingAs($admin)->putJson('/admin/homepage/items/order', ['section' => 'hero', 'order' => [$ib]])->assertStatus(422);

        $this->actingAs($admin)->patch("/admin/homepage/items/{$ia}", ['is_active' => '0', 'blurb' => 'Off'])->assertRedirect();
        $this->assertFalse(HomeItem::find($ia)->is_active);

        $this->actingAs($admin)->delete("/admin/homepage/items/{$ib}")->assertRedirect();
        $this->assertDatabaseMissing('home_items', ['id' => $ib]);
        $this->assertDatabaseHas('manga', ['id' => $b->id]);
    }

    public function test_homepage_settings_validate_promo_link(): void
    {
        $admin = User::factory()->admin()->create();
        foreach (['//evil.example', 'javascript:alert(1)', 'ftp://x'] as $bad) {
            $this->actingAs($admin)->put('/admin/homepage/settings', ['promo_cta_url' => $bad])->assertSessionHasErrors('promo_cta_url');
        }
        $this->actingAs($admin)->put('/admin/homepage/settings', ['promo_active' => '0', 'promo_cta_url' => '/premium', 'home_show_genres' => '0'])->assertSessionHasNoErrors();
        $this->assertSame('0', SiteSetting::get('promo_active'));
        $this->assertSame('0', SiteSetting::get('home_show_genres'));
    }

    public function test_site_settings_update_and_logo_upload(): void
    {
        Storage::fake('public');
        $super = User::factory()->superAdmin()->create();
        $this->actingAs($super)->put('/admin/settings', [
            'site_name' => 'REED Test', 'contact_instagram' => 'reed.test', 'contact_email' => 'hello@example.com',
            'community_require_approval' => '1', 'logo' => $this->fixtureUpload('banner.png'),
        ])->assertSessionHasNoErrors();

        $this->assertSame('REED Test', SiteSetting::get('site_name'));
        $this->assertSame('@reed.test', SiteSetting::get('contact_instagram'));
        $this->assertTrue(SiteSetting::bool('community_require_approval'));
        Storage::disk('public')->assertExists(SiteSetting::get('logo'));
        $this->get('/')->assertSee('REED Test');

        $this->actingAs($super)->put('/admin/settings', ['site_name' => '', 'contact_email' => 'not-an-email', 'contact_instagram' => 'bad handle!'])
            ->assertSessionHasErrors(['site_name', 'contact_email', 'contact_instagram']);
        $this->assertSame(1, ActivityLog::where('action', 'settings.updated')->count());
    }

    public function test_admin_searches_treat_wildcards_literally(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Staff Member']);
        User::factory()->create(['name' => 'under_score', 'email' => 'u1@example.com']);
        User::factory()->create(['name' => 'Plain Reader', 'email' => 'p1@example.com']);
        Genre::factory()->create(['name' => 'Slice of Life', 'slug' => 'slice-of-life']);
        Genre::factory()->create(['name' => 'Romance', 'slug' => 'romance']);

        $this->actingAs($admin)->get('/admin/users?q=_')->assertSee('under_score')->assertDontSee('Plain Reader');
        $this->actingAs($admin)->get('/admin/users?q=PLAIN')->assertSee('Plain Reader');
        $this->actingAs($admin)->get('/admin/genres?q=%25')->assertDontSee('Romance');
        $this->actingAs($admin)->get('/admin/genres?q=slice')->assertSee('Slice of Life')->assertDontSee('Romance');
        $this->actingAs($admin)->get('/admin/community?q=_')->assertOk();
    }

    public function test_unknown_setting_keys_are_ignored(): void
    {
        SiteSetting::put(['site_name' => 'Kept', 'APP_KEY' => 'nope', 'evil' => 'x']);
        $this->assertDatabaseMissing('site_settings', ['key' => 'APP_KEY']);
        $this->assertDatabaseMissing('site_settings', ['key' => 'evil']);
        $this->assertSame('Kept', SiteSetting::get('site_name'));
    }

    public function test_activity_log_never_stores_password_fields(): void
    {
        $log = ActivityLog::record('test.action', 'Testing', null, [
            'password' => 'secret', 'new_password' => 'x', 'remember_token' => 't', 'kept' => 'yes',
            'changes' => ['title' => 'A', 'API_KEY' => 'k'],
        ]);
        $this->assertSame(['kept' => 'yes', 'changes' => ['title' => 'A']], $log->fresh()->properties);
    }
}
