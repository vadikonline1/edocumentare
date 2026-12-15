<?php

namespace App\View\Components;

use App\Services\Captcha\CaptchaVerifier;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Afișează widgetul CAPTCHA activ (Turnstile sau reCAPTCHA) și scriptul lui.
 *
 * $callback este numele unei funcții JavaScript globale apelate când utilizatorul rezolvă provocarea.
 */
class Captcha extends Component
{
    public function __construct(private CaptchaVerifier $verifier, public ?string $callback = null) {}

    public function render(): View
    {
        return view('components.captcha', [
            'provider' => $this->verifier->provider(),
            'siteKey' => $this->verifier->siteKey(),
        ]);
    }
}
