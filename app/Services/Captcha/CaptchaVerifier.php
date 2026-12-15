<?php

namespace App\Services\Captcha;

use Illuminate\Connection\ConnectionException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

/**
 * Verifică tokenul trimis de widgetul Cloudflare Turnstile sau Google reCAPTCHA.
 *
 * Provider-ul se alege din CAPTCHA_PROVIDER. Fără cheie secretă, verificarea eșuează,
 * cu excepția mediilor local și testing, unde e ocolită ca să nu blocheze dezvoltarea.
 */
final class CaptchaVerifier
{
    public const PROVIDER_TURNSTILE = 'turnstile';

    public const PROVIDER_RECAPTCHA = 'recaptcha';

    private const ENDPOINTS = [
        self::PROVIDER_TURNSTILE => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
        self::PROVIDER_RECAPTCHA => 'https://www.google.com/recaptcha/api/siteverify',
    ];

    private const RESPONSE_FIELDS = [
        self::PROVIDER_TURNSTILE => 'cf-turnstile-response',
        self::PROVIDER_RECAPTCHA => 'g-recaptcha-response',
    ];

    /**
     * @throws InvalidArgumentException când CAPTCHA_PROVIDER nu e recunoscut
     */
    public function provider(): string
    {
        $provider = (string) config('services.captcha.provider', self::PROVIDER_TURNSTILE);

        if (! array_key_exists($provider, self::ENDPOINTS)) {
            throw new InvalidArgumentException("Provider CAPTCHA necunoscut: {$provider}.");
        }

        return $provider;
    }

    public function siteKey(): ?string
    {
        $key = config("services.{$this->provider()}.site_key");

        return is_string($key) && $key !== '' ? $key : null;
    }

    /**
     * Numele câmpului din formular în care widgetul pune tokenul.
     */
    public function responseField(): string
    {
        return self::RESPONSE_FIELDS[$this->provider()];
    }

    public function verify(?string $token, ?string $remoteIp = null): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        $secret = config("services.{$this->provider()}.secret");

        if (! is_string($secret) || $secret === '') {
            return $this->bypassAllowed();
        }

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post(self::ENDPOINTS[$this->provider()], [
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $remoteIp,
                ]);
        } catch (ConnectionException) {
            return false;
        }

        return $response->successful() && $response->json('success') === true;
    }

    private function bypassAllowed(): bool
    {
        return app()->environment(['local', 'testing']);
    }
}
