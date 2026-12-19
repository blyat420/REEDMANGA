<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        putenv('REED_ADMIN_PASSWORD');
        unset($_ENV['REED_ADMIN_PASSWORD'], $_SERVER['REED_ADMIN_PASSWORD']);
        parent::tearDown();
    }

    private function setPassword(string $pw): void
    {
        putenv('REED_ADMIN_PASSWORD='.$pw);
        $_ENV['REED_ADMIN_PASSWORD'] = $_SERVER['REED_ADMIN_PASSWORD'] = $pw;
    }

    public function test_creates_a_super_admin_with_a_hashed_password(): void
    {
        $this->setPassword('Adm1nPassword');
        $this->artisan('reed:create-admin', ['--email' => 'Boss@Example.com', '--name' => 'Boss', '--no-interaction' => true])->assertSuccessful();

        $user = User::where('email', 'boss@example.com')->firstOrFail();
        $this->assertSame(User::ROLE_SUPER_ADMIN, $user->role);
        $this->assertTrue(Hash::check('Adm1nPassword', $user->password));
        $this->assertNotSame('Adm1nPassword', $user->getRawOriginal('password'));
    }

    public function test_rejects_weak_password_duplicates_and_bad_roles(): void
    {
        $this->setPassword('short');
        $this->artisan('reed:create-admin', ['--email' => 'a@example.com', '--name' => 'A', '--no-interaction' => true])->assertFailed();
        $this->assertSame(0, User::count());

        $this->setPassword('Adm1nPassword');
        $this->artisan('reed:create-admin', ['--email' => 'a@example.com', '--name' => 'Admin A', '--role' => 'god', '--no-interaction' => true])->assertExitCode(2);

        User::factory()->create(['email' => 'reader@example.com']);
        $this->artisan('reed:create-admin', ['--email' => 'reader@example.com', '--name' => 'Reader', '--no-interaction' => true])->assertFailed();
        $this->artisan('reed:create-admin', ['--email' => 'reader@example.com', '--role' => 'admin', '--promote' => true, '--no-interaction' => true])->assertSuccessful();
        $this->assertSame(User::ROLE_ADMIN, User::where('email', 'reader@example.com')->value('role'));
    }
}
