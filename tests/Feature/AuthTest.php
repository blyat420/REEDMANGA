<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_reader_can_register_and_password_is_hashed(): void
    {
        $this->post('/register', [
            'name' => 'New Reader', 'email' => 'New@Example.com',
            'password' => 'secret1234', 'password_confirmation' => 'secret1234', 'terms' => '1',
        ])->assertRedirect();

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(User::ROLE_USER, $user->role);
        $this->assertNotSame('secret1234', $user->getRawOriginal('password'));
        $this->assertTrue(Hash::check('secret1234', $user->password));
    }

    public function test_registration_cannot_assign_a_role(): void
    {
        $this->post('/register', [
            'name' => 'Sneaky', 'email' => 'sneaky@example.com', 'role' => 'super_admin', 'is_active' => '1',
            'password' => 'secret1234', 'password_confirmation' => 'secret1234', 'terms' => '1',
        ]);
        $this->assertSame(User::ROLE_USER, User::where('email', 'sneaky@example.com')->value('role'));
    }

    public function test_registration_validates_input(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $this->post('/register', ['name' => 'X', 'email' => 'taken@example.com', 'password' => 'short', 'password_confirmation' => 'nope'])
            ->assertSessionHasErrors(['name', 'email', 'password', 'terms']);
        $this->assertGuest();
    }

    public function test_login_uses_a_generic_error_and_logout_works(): void
    {
        $user = User::factory()->create(['email' => 'reader@example.com', 'password' => 'secret1234']);

        $this->post('/login', ['email' => 'reader@example.com', 'password' => 'wrong-pass1'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong-pass1'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => 'READER@example.com', 'password' => 'secret1234'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);

        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_deactivated_account_cannot_sign_in_and_is_signed_out(): void
    {
        $user = User::factory()->inactive()->create(['email' => 'off@example.com', 'password' => 'secret1234']);
        $this->post('/login', ['email' => 'off@example.com', 'password' => 'secret1234'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $active = User::factory()->create();
        $this->actingAs($active)->get('/profile')->assertOk();
        $active->forceFill(['is_active' => false])->save();
        $this->actingAs($active)->get('/profile')->assertRedirect();
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        User::factory()->create(['email' => 'reader@example.com']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'reader@example.com', 'password' => 'wrong-pass1']);
        }
        $this->post('/login', ['email' => 'reader@example.com', 'password' => 'wrong-pass1'])->assertStatus(429);
    }

    public function test_admin_login_rejects_reader_accounts(): void
    {
        User::factory()->create(['email' => 'reader@example.com', 'password' => 'secret1234']);
        $this->post('/admin/login', ['email' => 'reader@example.com', 'password' => 'secret1234'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $admin = User::factory()->admin()->create(['email' => 'editor@example.com', 'password' => 'secret1234']);
        $this->post('/admin/login', ['email' => 'editor@example.com', 'password' => 'secret1234'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_profile_update_avatar_and_password(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['password' => 'secret1234']);

        $this->actingAs($user)->put('/profile', [
            'name' => 'Renamed', 'email' => $user->email, 'bio' => 'Reads a lot.', 'avatar' => $this->fixtureUpload('cover.jpg'),
        ])->assertRedirect(route('profile'));
        $user->refresh();
        $this->assertSame('Renamed', $user->name);
        $this->assertMatchesRegularExpression('#^avatars/'.$user->id.'/[0-9a-f-]{36}\.jpg$#', $user->avatar);
        Storage::disk('public')->assertExists($user->avatar);

        $this->actingAs($user)->put('/profile', ['name' => 'Renamed', 'email' => $user->email, 'avatar' => $this->fixtureUpload('not-an-image.png')])
            ->assertSessionHasErrors('avatar');

        $old = $user->avatar;
        $this->actingAs($user)->delete('/profile/avatar')->assertRedirect();
        $this->assertNull($user->fresh()->avatar);
        Storage::disk('public')->assertMissing($old);

        $this->actingAs($user)->put('/profile/password', ['current_password' => 'wrong-one1', 'password' => 'another123', 'password_confirmation' => 'another123'])
            ->assertSessionHasErrorsIn('password', 'current_password');
        $this->actingAs($user)->put('/profile/password', ['current_password' => 'secret1234', 'password' => 'another123', 'password_confirmation' => 'another123'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('another123', $user->fresh()->password));
    }

    public function test_profile_page_never_prefills_a_password(): void
    {
        $user = User::factory()->create();
        $html = $this->actingAs($user)->get('/profile')->assertOk()->getContent();
        $this->assertDoesNotMatchRegularExpression('/type="password"[^>]*value="[^"]+"/', $html);
        $this->assertStringNotContainsString($user->password, $html);
    }

    public function test_guests_are_sent_to_the_right_login(): void
    {
        $this->get('/profile')->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/manga')->assertRedirect(route('admin.login'));
    }
}
