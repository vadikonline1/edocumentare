<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guests_are_redirected_to_the_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    #[Test]
    public function listed_admin_email_can_open_the_panel(): void
    {
        config(['app.admin_emails' => ['admin@edocumentare.md']]);

        $admin = User::factory()->create(['email' => 'admin@edocumentare.md']);

        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    #[Test]
    public function other_users_are_forbidden_from_the_panel(): void
    {
        config(['app.admin_emails' => ['admin@edocumentare.md']]);

        $user = User::factory()->create(['email' => 'client@example.com']);

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }
}
