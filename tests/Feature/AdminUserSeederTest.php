<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_creates_the_admin_with_the_configured_password(): void
    {
        config(['app.admin_emails' => ['admin@edocumentare.md'], 'app.admin_password' => 'parola-lunga-123']);

        $this->seed(AdminUserSeeder::class);

        $admin = User::query()->where('email', 'admin@edocumentare.md')->firstOrFail();
        $this->assertTrue(Hash::check('parola-lunga-123', $admin->password));
    }

    #[Test]
    public function it_keeps_an_existing_admin_password_on_rerun(): void
    {
        config(['app.admin_emails' => ['admin@edocumentare.md'], 'app.admin_password' => 'parola-initiala-1']);
        $this->seed(AdminUserSeeder::class);

        config(['app.admin_password' => 'parola-noua-deploy-2']);
        $this->seed(AdminUserSeeder::class);

        $this->assertSame(1, User::query()->where('email', 'admin@edocumentare.md')->count());
        $this->assertTrue(Hash::check('parola-initiala-1', User::query()->first()->password));
    }

    #[Test]
    public function it_creates_nothing_without_a_password(): void
    {
        config(['app.admin_emails' => ['admin@edocumentare.md'], 'app.admin_password' => null]);

        $this->seed(AdminUserSeeder::class);

        $this->assertSame(0, User::query()->count());
    }
}
