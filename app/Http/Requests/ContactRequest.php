<?php

namespace App\Http\Requests;

use App\Rules\ValidCaptcha;
use App\Services\Captcha\CaptchaVerifier;
use Illuminate\Foundation\Http\FormRequest;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            app(CaptchaVerifier::class)->responseField() => ['required', new ValidCaptcha],
        ];
    }
}
