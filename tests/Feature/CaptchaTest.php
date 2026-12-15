<?php

namespace Tests\Feature;

use App\Rules\ValidCaptcha;
use App\Services\Captcha\CaptchaVerifier;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CaptchaTest extends TestCase
{
    #[Test]
    public function turnstile_token_is_verified_against_cloudflare(): void
    {
        config(['services.captcha.provider' => 'turnstile', 'services.turnstile.secret' => 'secret-turnstile']);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);

        $this->assertTrue(app(CaptchaVerifier::class)->verify('token-ok', '203.0.113.5'));

        Http::assertSent(fn ($request) => $request->url() === 'https://challenges.cloudflare.com/turnstile/v0/siteverify'
            && $request['secret'] === 'secret-turnstile'
            && $request['response'] === 'token-ok'
            && $request['remoteip'] === '203.0.113.5');
    }

    #[Test]
    public function recaptcha_token_is_verified_against_google(): void
    {
        config(['services.captcha.provider' => 'recaptcha', 'services.recaptcha.secret' => 'secret-recaptcha']);
        Http::fake(['www.google.com/*' => Http::response(['success' => true])]);

        $this->assertTrue(app(CaptchaVerifier::class)->verify('token-ok'));
        $this->assertSame('g-recaptcha-response', app(CaptchaVerifier::class)->responseField());

        Http::assertSent(fn ($request) => $request->url() === 'https://www.google.com/recaptcha/api/siteverify');
    }

    #[Test]
    public function a_rejected_token_fails(): void
    {
        config(['services.captcha.provider' => 'turnstile', 'services.turnstile.secret' => 'secret-turnstile']);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false])]);

        $this->assertFalse(app(CaptchaVerifier::class)->verify('token-bad'));
    }

    #[Test]
    public function an_empty_token_fails_without_calling_the_provider(): void
    {
        config(['services.turnstile.secret' => 'secret-turnstile']);
        Http::fake();

        $this->assertFalse(app(CaptchaVerifier::class)->verify(null));
        $this->assertFalse(app(CaptchaVerifier::class)->verify(''));
        Http::assertNothingSent();
    }

    #[Test]
    public function a_missing_secret_fails_in_production(): void
    {
        config(['services.captcha.provider' => 'turnstile', 'services.turnstile.secret' => null]);
        $this->app->detectEnvironment(fn () => 'production');
        Http::fake();

        $this->assertFalse(app(CaptchaVerifier::class)->verify('token-ok'));
        Http::assertNothingSent();
    }

    #[Test]
    public function a_missing_secret_is_bypassed_in_testing(): void
    {
        config(['services.captcha.provider' => 'turnstile', 'services.turnstile.secret' => null]);
        Http::fake();

        $this->assertTrue(app(CaptchaVerifier::class)->verify('anything'));
    }

    #[Test]
    public function an_unknown_provider_is_rejected(): void
    {
        config(['services.captcha.provider' => 'hcaptcha']);

        $this->expectException(InvalidArgumentException::class);
        app(CaptchaVerifier::class)->provider();
    }

    #[Test]
    public function the_validation_rule_reports_a_failed_check(): void
    {
        config(['services.captcha.provider' => 'turnstile', 'services.turnstile.secret' => 'secret-turnstile']);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false])]);

        $validator = Validator::make(
            ['cf-turnstile-response' => 'token-bad'],
            ['cf-turnstile-response' => ['required', new ValidCaptcha]],
        );

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function the_validation_rule_passes_a_valid_check(): void
    {
        config(['services.captcha.provider' => 'turnstile', 'services.turnstile.secret' => 'secret-turnstile']);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);

        $validator = Validator::make(
            ['cf-turnstile-response' => 'token-ok'],
            ['cf-turnstile-response' => ['required', new ValidCaptcha]],
        );

        $this->assertFalse($validator->fails());
    }
}
