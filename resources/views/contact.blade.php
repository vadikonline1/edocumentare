<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Contact · edocumentare.md</title>
</head>
<body>
    <main>
        <h1>Contact</h1>

        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('contact.store') }}">
            @csrf

            <label>
                Nume
                <input type="text" name="name" value="{{ old('name') }}" required maxlength="120">
            </label>
            @error('name') <p role="alert">{{ $message }}</p> @enderror

            <label>
                Email
                <input type="email" name="email" value="{{ old('email') }}" required maxlength="190">
            </label>
            @error('email') <p role="alert">{{ $message }}</p> @enderror

            <label>
                Telefon (opțional)
                <input type="tel" name="phone" value="{{ old('phone') }}" maxlength="30">
            </label>
            @error('phone') <p role="alert">{{ $message }}</p> @enderror

            <label>
                Mesaj
                <textarea name="message" required minlength="10" maxlength="5000">{{ old('message') }}</textarea>
            </label>
            @error('message') <p role="alert">{{ $message }}</p> @enderror

            <x-captcha />
            @error(app(\App\Services\Captcha\CaptchaVerifier::class)->responseField())
                <p role="alert">{{ $message }}</p>
            @enderror

            <button type="submit">Trimite</button>
        </form>
    </main>
</body>
</html>
