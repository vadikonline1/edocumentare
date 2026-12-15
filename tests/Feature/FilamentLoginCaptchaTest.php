<?php

namespace Tests\Feature;

use App\Filament\Auth\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FilamentLoginCaptchaTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function login_fails_when_the_captcha_is_rejected(): void
    {
        config([
            'services.captcha.provider' => 'turnstile',
            'services.turnstile.secret' => 'secret-turnstile',
            'app.admin_emails' => ['admin@edocumentare.md'],
        ]);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false])]);

        User::factory()->create(['email' => 'admin@edocumentare.md', 'password' => 'parola-test-123']);

        Livewire::test(Login::class)
            ->set('data.email', 'admin@edocumentare.md')
            ->set('data.password', 'parola-test-123')
            ->set('data.captcha', 'token-bad')
            ->call('authenticate')
            ->assertHasErrors(['data.captcha']);

        $this->assertGuest();
    }

    #[Test]
    public function login_succeeds_when_the_captcha_passes_and_the_admin_is_listed(): void
    {
        config([
            'services.captcha.provider' => 'turnstile',
            'services.turnstile.secret' => 'secret-turnstile',
            'app.admin_emails' => ['admin@edocumentare.md'],
        ]);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);

        User::factory()->create(['email' => 'admin@edocumentare.md', 'password' => 'parola-test-123']);

        Livewire::test(Login::class)
            ->set('data.email', 'admin@edocumentare.md')
            ->set('data.password', 'parola-test-123')
            ->set('data.captcha', 'token-ok')
            ->call('authenticate')
            ->assertHasNoErrors();

        $this->assertAuthenticated();
    }
}
