<div x-data x-init="window.filamentCaptchaSet = (token) => $wire.set('data.captcha', token)">
    <x-captcha callback="filamentCaptchaSet" />
</div>
