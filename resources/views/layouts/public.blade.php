<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'edocumentare.md')</title>
    <meta name="description" content="@yield('description', 'Verificarea dosarelor și a anchetelor, explicată clar.')">

    @fonts
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="flex min-h-screen flex-col bg-paper font-sans text-ink antialiased">
    <a href="#continut" class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-10 focus:bg-surface focus:px-4 focus:py-2 focus:text-ink focus:ring-1 focus:ring-ink">
        Sari la conținut
    </a>

    <header class="border-b border-rule">
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-6 px-6 py-5">
            <a href="{{ route('home') }}" class="font-display text-2xl tracking-tight">edocumentare.md</a>

            <nav aria-label="Principal" class="flex items-center gap-6 text-[0.95rem]">
                <a href="{{ route('home') }}#servicii" class="text-slate hover:text-ink">Servicii</a>
                <a href="{{ route('contact') }}" class="font-medium text-ink underline decoration-stamp decoration-2 underline-offset-8 hover:decoration-stamp-deep">Contact</a>
            </nav>
        </div>
    </header>

    <main id="continut" class="mx-auto w-full max-w-5xl flex-1 px-6">
        @yield('content')
    </main>

    <footer class="mt-24 border-t border-rule">
        <div class="mx-auto flex max-w-5xl flex-col gap-2 px-6 py-8 text-sm text-slate sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ date('Y') }} edocumentare.md</p>
            <a href="mailto:{{ config('app.contact_email') }}" class="text-ink underline decoration-rule underline-offset-4 hover:decoration-ink">{{ config('app.contact_email') }}</a>
        </div>
    </footer>
</body>
</html>
