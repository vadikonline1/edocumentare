@if ($siteKey)
    @if ($provider === 'turnstile')
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        <div class="cf-turnstile" data-sitekey="{{ $siteKey }}" @if ($callback) data-callback="{{ $callback }}" @endif></div>
    @else
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
        <div class="g-recaptcha" data-sitekey="{{ $siteKey }}" @if ($callback) data-callback="{{ $callback }}" @endif></div>
    @endif
@endif
