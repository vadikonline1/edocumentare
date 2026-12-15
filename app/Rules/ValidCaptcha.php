<?php

namespace App\Rules;

use App\Services\Captcha\CaptchaVerifier;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Validează tokenul CAPTCHA din câmpul widgetului (cf-turnstile-response sau g-recaptcha-response).
 */
class ValidCaptcha implements ValidationRule
{
    /**
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $token = is_string($value) ? $value : null;

        if (! app(CaptchaVerifier::class)->verify($token, request()->ip())) {
            $fail('Verificarea anti-bot a eșuat. Încearcă din nou.');
        }
    }
}
