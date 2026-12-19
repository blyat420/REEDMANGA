<?php

namespace Tests\Feature\Admin;

use App\Models\Manga;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    private const STAFF_PAGES = ['/admin', '/admin/manga', '/admin/manga/create', '/admin/manga/trash', '/admin/chapters', '/admin/genres',
        '/admin/genres/create', '/admin/homepage', '/admin/community', '/admin/users', '/admin/activity', '/admin/account'];

    public function test_readers_get_403_on_every_admin_page(): void
    {
        $reader = User::factory()->create();
        foreach ([...self::STAFF_PAGES, '/admin/settings'] as $url) {
            $this->actingAs($reader)->get($url)->assertForbidden();
        }
        $this->actingAs($reader)->post('/admin/manga', ['title' => 'X'])->assertForbidden();
    }

    public function test_admin_can_open_staff_pages_but_not_super_admin_ones(): void
    {
        $admin = User::factory()->admin()->create();
        foreach (self::STAFF_PAGES as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($admin)->get('/admin/settings')->assertForbidden();
        $this->actingAs($admin)->put('/admin/settings', ['site_name' => 'Hacked'])->assertForbidden();

        $reader = User::factory()->create();
        $this->actingAs($admin)->patch("/admin/users/{$reader->id}/role", ['role' => 'super_admin'])->assertForbidden();
        $this->assertSame(User::ROLE_USER, $reader->fresh()->role);
    }

    public function test_super_admin_can_open_settings(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())->get('/admin/settings')->assertOk();
    }

    public function test_only_super_admin_can_trash_or_delete_manga(): void
    {
        $admin = User::factory()->admin()->create();
        $manga = Manga::factory()->create();
        $this->actingAs($admin)->delete("/admin/manga/{$manga->id}")->assertForbidden();
        $this->assertNotSoftDeleted($manga);

        $super = User::factory()->superAdmin()->create();
        $this->actingAs($super)->delete("/admin/manga/{$manga->id}")->assertRedirect();
        $this->assertSoftDeleted($manga);
        $this->actingAs($admin)->post("/admin/manga/{$manga->id}/restore")->assertForbidden();
    }

    public function test_user_status_rules(): void
    {
        $super = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin()->create();
        $reader = User::factory()->create();

        // Nobody can deactivate themselves; the last active super admin is protected.
        $this->actingAs($super)->patch("/admin/users/{$super->id}/status", ['is_active' => 0])->assertForbidden();
        // Admins manage readers only.
        $this->actingAs($admin)->patch("/admin/users/{$super->id}/status", ['is_active' => 0])->assertForbidden();
        $this->actingAs($admin)->patch("/admin/users/{$reader->id}/status", ['is_active' => 0])->assertRedirect();
        $this->assertFalse($reader->fresh()->is_active);

        // A super admin can't demote themselves either.
        $this->actingAs($super)->patch("/admin/users/{$super->id}/role", ['role' => 'user'])->assertForbidden();
        $this->actingAs($super)->patch("/admin/users/{$reader->id}/role", ['role' => 'admin'])->assertRedirect();
        $this->assertSame(User::ROLE_ADMIN, $reader->fresh()->role);
        $this->actingAs($super)->patch("/admin/users/{$reader->id}/role", ['role' => 'emperor'])->assertSessionHasErrors('role');
    }

    public function test_deactivated_staff_lose_access(): void
    {
        $admin = User::factory()->admin()->inactive()->create();
        $this->actingAs($admin)->get('/admin')->assertRedirect();
        $this->assertGuest();
    }

    public function test_hidden_admin_buttons_are_backed_by_server_checks(): void
    {
        // Settings link is hidden for admins, and the route itself refuses them too.
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin')->assertDontSee(route('admin.settings.edit'));
        $this->actingAs($admin)->get('/admin/settings')->assertForbidden();
    }
}
