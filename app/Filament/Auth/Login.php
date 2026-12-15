<?php

namespace App\Filament\Auth;

use App\Services\Captcha\CaptchaVerifier;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Exposed;

/**
 * Pagina de login a panoului admin, cu verificare CAPTCHA înainte de parolă.
 */
class Login extends BaseLogin
{
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getRememberFormComponent(),
                ViewField::make('captcha')
                    ->view('filament.auth.captcha-field')
                    ->dehydrated(false),
            ]);
    }

    #[Exposed]
    public function authenticate(): ?LoginResponse
    {
        $token = $this->data['captcha'] ?? null;

        if (! app(CaptchaVerifier::class)->verify(is_string($token) ? $token : null, request()->ip())) {
            throw ValidationException::withMessages([
                'data.captcha' => 'Verificarea anti-bot a eșuat. Încearcă din nou.',
            ]);
        }

        return parent::authenticate();
    }
}
