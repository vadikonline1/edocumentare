@extends('layouts.public')

@section('title', 'Dosarul dumneavoastră, explicat clar · edocumentare.md')

@section('content')
    <section class="grid gap-14 pt-16 pb-20 md:grid-cols-[1.15fr_0.85fr] md:pt-24">
        <div>
            <h1 class="font-display text-5xl leading-[1.04] tracking-tight text-ink md:text-6xl">
                Dosarul dumneavoastră, explicat clar.
            </h1>
            <p class="mt-7 max-w-[34rem] text-lg leading-relaxed text-slate">
                Vă spunem în ce etapă se află dosarul sau ancheta, ce urmează și ce trebuie să faceți, fără termeni juridici greu de înțeles.
            </p>
            <div class="mt-10 flex flex-wrap items-center gap-x-8 gap-y-4">
                <a href="{{ route('contact') }}" class="inline-flex items-center bg-stamp px-6 py-3 font-medium text-white transition-colors hover:bg-stamp-deep">
                    Scrieți-ne
                </a>
                <a href="#servicii" class="font-medium text-ink underline decoration-rule decoration-2 underline-offset-8 hover:decoration-ink">
                    Vedeți serviciile
                </a>
            </div>
        </div>

        <aside class="self-end border-t-2 border-ink pt-6" aria-labelledby="cum-lucram">
            <h2 id="cum-lucram" class="font-display text-2xl text-ink">Cum lucrăm</h2>
            <ol class="mt-6 divide-y divide-rule">
                <li class="grid grid-cols-[2.5rem_1fr] gap-4 py-5">
                    <span class="font-display text-2xl text-stamp">1</span>
                    <div>
                        <p class="font-medium">Trimiteți datele</p>
                        <p class="mt-1 text-[0.95rem] text-slate">Numele și numărul dosarului, prin formularul de contact.</p>
                    </div>
                </li>
                <li class="grid grid-cols-[2.5rem_1fr] gap-4 py-5">
                    <span class="font-display text-2xl text-stamp">2</span>
                    <div>
                        <p class="font-medium">Verificăm stadiul</p>
                        <p class="mt-1 text-[0.95rem] text-slate">Analizăm documentele și identificăm etapa actuală.</p>
                    </div>
                </li>
                <li class="grid grid-cols-[2.5rem_1fr] gap-4 py-5">
                    <span class="font-display text-2xl text-stamp">3</span>
                    <div>
                        <p class="font-medium">Primiți răspunsul</p>
                        <p class="mt-1 text-[0.95rem] text-slate">Un mesaj clar cu pașii următori, pe emailul dumneavoastră.</p>
                    </div>
                </li>
            </ol>
        </aside>
    </section>

    <section id="servicii" class="border-t border-rule py-16 scroll-mt-8" aria-labelledby="servicii-titlu">
        <h2 id="servicii-titlu" class="font-display text-4xl tracking-tight text-ink">Servicii</h2>

        <ul class="mt-10 divide-y divide-rule border-y border-rule">
            <li class="grid gap-3 py-8 md:grid-cols-[1fr_1.4fr] md:gap-12">
                <h3 class="font-display text-2xl text-ink">Stadiul dosarului</h3>
                <p class="text-slate">Aflați în ce etapă se află dosarul dumneavoastră și ce acțiuni urmează din partea instituțiilor.</p>
            </li>
            <li class="grid gap-3 py-8 md:grid-cols-[1fr_1.4fr] md:gap-12">
                <h3 class="font-display text-2xl text-ink">Anchete și adresă de email</h3>
                <p class="text-slate">Primiți o adresă de email pe domeniul nostru pentru anchetă. Mesajele ajung direct la echipa noastră.</p>
            </li>
            <li class="grid gap-3 py-8 md:grid-cols-[1fr_1.4fr] md:gap-12">
                <h3 class="font-display text-2xl text-ink">Plata serviciilor</h3>
                <p class="text-slate">Achitați serviciul online, cu cardul, fără să mergeți la sediu.</p>
            </li>
        </ul>
    </section>
@endsection
