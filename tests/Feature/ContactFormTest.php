<?php

namespace Tests\Feature;

use App\Mail\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_contact_page_renders_the_captcha_widget(): void
    {
        config(['services.captcha.provider' => 'turnstile', 'services.turnstile.site_key' => 'site-key-test']);

        $this->get('/contact')
            ->assertOk()
            ->assertSee('cf-turnstile', false)
            ->assertSee('site-key-test', false);
    }

    #[Test]
    public function a_valid_submission_with_a_passing_captcha_is_queued_to_the_contact_address(): void
    {
        config(['services.captcha.provider' => 'turnstile', 'services.turnstile.secret' => 'secret-turnstile']);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);
        Mail::fake();

        $this->post('/contact', [
            'name' => 'Vadim Purici',
            'email' => 'client@example.com',
            'phone' => '+37360000000',
            'message' => 'Vreau informații despre o anchetă.',
            'cf-turnstile-response' => 'token-ok',
        ])->assertRedirect('/contact');

        Mail::assertQueued(ContactMessage::class, fn (ContactMessage $mail) => $mail->hasTo('contact@edocumentare.md')
            && $mail->contact['email'] === 'client@example.com');
    }

    #[Test]
    public function a_failed_captcha_blocks_the_submission(): void
    {
        config(['services.captcha.provider' => 'turnstile', 'services.turnstile.secret' => 'secret-turnstile']);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false])]);
        Mail::fake();

        $this->post('/contact', [
            'name' => 'Vadim Purici',
            'email' => 'client@example.com',
            'message' => 'Vreau informații despre o anchetă.',
            'cf-turnstile-response' => 'token-bad',
        ])->assertSessionHasErrors('cf-turnstile-response');

        Mail::assertNothingQueued();
    }

    #[Test]
    public function a_missing_captcha_token_is_rejected(): void
    {
        config(['services.captcha.provider' => 'turnstile', 'services.turnstile.secret' => 'secret-turnstile']);
        Http::fake();
        Mail::fake();

        $this->post('/contact', [
            'name' => 'Vadim Purici',
            'email' => 'client@example.com',
            'message' => 'Vreau informații despre o anchetă.',
        ])->assertSessionHasErrors('cf-turnstile-response');

        Http::assertNothingSent();
        Mail::assertNothingQueued();
    }

    #[Test]
    public function invalid_fields_are_reported(): void
    {
        config(['services.captcha.provider' => 'recaptcha', 'services.recaptcha.secret' => 'secret-recaptcha']);
        Http::fake(['www.google.com/*' => Http::response(['success' => true])]);

        $this->post('/contact', [
            'name' => '',
            'email' => 'nu-este-email',
            'message' => 'scurt',
            'g-recaptcha-response' => 'token-ok',
        ])->assertSessionHasErrors(['name', 'email', 'message']);
    }
}
