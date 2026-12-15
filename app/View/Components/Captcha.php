<?php

namespace App\View\Components;

use App\Services\Captcha\CaptchaVerifier;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Afișează widgetul CAPTCHA activ (Turnstile sau reCAPTCHA) și scriptul lui.
 */
class Captcha extends Component
{
    public function __construct(private CaptchaVerifier $verifier) {}

    public function render(): View
    {
        return view('components.captcha', [
            'provider' => $this->verifier->provider(),
            'siteKey' => $this->verifier->siteKey(),
        ]);
    }
}
