@extends('layouts.public')

@section('title', 'Contact · edocumentare.md')
@section('description', 'Scrieți-ne despre dosarul dumneavoastră. Vă răspundem pe adresa de email pe care ne-o lăsați.')

@section('content')
    <section class="grid gap-14 pt-16 pb-20 md:grid-cols-[0.9fr_1.1fr] md:pt-24">
        <div>
            <h1 class="font-display text-5xl leading-[1.04] tracking-tight text-ink md:text-6xl">Scrieți-ne</h1>
            <p class="mt-7 max-w-[30rem] text-lg leading-relaxed text-slate">
                Descrieți pe scurt situația. Vă răspundem pe adresa de email pe care ne-o lăsați.
            </p>
        </div>

        <div class="border-t-2 border-ink pt-8">
            @if (session('status'))
                <p role="status" class="mb-8 border-l-2 border-stamp bg-surface px-4 py-3 text-ink">
                    {{ session('status') }}
                </p>
            @endif

            <form method="POST" action="{{ route('contact.store') }}" class="grid gap-7" novalidate>
                @csrf

                <div>
                    <label for="name" class="block font-medium">Nume și prenume</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name"
                        aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" aria-describedby="name-eroare"
                        class="mt-2 w-full border border-rule bg-surface px-4 py-3 text-ink transition-colors focus:border-ink">
                    @error('name') <p id="name-eroare" role="alert" class="mt-2 text-sm text-stamp-deep">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="block font-medium">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email"
                        aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" aria-describedby="email-eroare"
                        class="mt-2 w-full border border-rule bg-surface px-4 py-3 text-ink transition-colors focus:border-ink">
                    @error('email') <p id="email-eroare" role="alert" class="mt-2 text-sm text-stamp-deep">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="phone" class="block font-medium">Telefon <span class="font-normal text-slate">(opțional)</span></label>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" maxlength="30" autocomplete="tel"
                        aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}" aria-describedby="phone-eroare"
                        class="mt-2 w-full border border-rule bg-surface px-4 py-3 text-ink transition-colors focus:border-ink">
                    @error('phone') <p id="phone-eroare" role="alert" class="mt-2 text-sm text-stamp-deep">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="message" class="block font-medium">Mesaj</label>
                    <textarea id="message" name="message" rows="6" required minlength="10" maxlength="5000"
                        aria-invalid="{{ $errors->has('message') ? 'true' : 'false' }}" aria-describedby="message-eroare"
                        class="mt-2 w-full border border-rule bg-surface px-4 py-3 text-ink transition-colors focus:border-ink">{{ old('message') }}</textarea>
                    @error('message') <p id="message-eroare" role="alert" class="mt-2 text-sm text-stamp-deep">{{ $message }}</p> @enderror
                </div>

                <div>
                    <x-captcha />
                    @error(app(\App\Services\Captcha\CaptchaVerifier::class)->responseField())
                        <p role="alert" class="mt-2 text-sm text-stamp-deep">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <button type="submit" class="bg-stamp px-6 py-3 font-medium text-white transition-colors hover:bg-stamp-deep">
                        Trimiteți mesajul
                    </button>
                </div>
            </form>
        </div>
    </section>
@endsection
