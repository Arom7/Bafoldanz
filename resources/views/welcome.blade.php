<!DOCTYPE html>
<html lang="es" class="dark">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="description" content="{{ $landing['hero']['subtitle'] }}">
    <title>{{ $landing['brand']['name'] }} · {{ $landing['brand']['subtitle'] }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
        rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>

<body
    class="landing-body min-h-screen overflow-x-hidden bg-bg font-body text-text antialiased selection:bg-primary selection:text-white">

    @php
        $whatsappSeparator = str_contains($landing['whatsapp'], '?') ? '&' : '?';
        $whatsappUrl = $landing['whatsapp'] . $whatsappSeparator . 'text=' . rawurlencode($landing['whatsapp_message']);
    @endphp

    <header
        class="fixed top-0 z-50 w-full border-b border-border/50 bg-bg/90 pt-[env(safe-area-inset-top)] backdrop-blur-2xl">
        <div class="mx-auto flex h-16 w-full max-w-lg items-center justify-between px-5 md:max-w-5xl">
            <a href="{{ url('/') }}" class="flex items-center gap-3"
                aria-label="{{ $landing['brand']['name'] }} · inicio">
                <img src="{{ asset($landing['brand']['logo']) }}" alt="Logo {{ $landing['brand']['name'] }}"
                    class="h-9 w-9 rounded-full border border-border object-cover">
                <span class="flex flex-col">
                    <span
                        class="font-sans text-base font-bold leading-none tracking-wider text-white">{{ $landing['brand']['name'] }}</span>
                    <span
                        class="mt-0.5 text-[10px] uppercase tracking-widest text-muted">{{ $landing['brand']['subtitle'] }}</span>
                </span>
            </a>
            <a href="{{ route('students.create') }}"
                class="inline-flex h-9 items-center rounded-full bg-primary px-3.5 text-xs font-semibold text-white shadow-[0_0_15px_rgba(255,29,104,0.35)] transition-transform active:scale-95">
                Iniciar Sesion
            </a>
        </div>
    </header>

    <main class="mx-auto flex w-full max-w-lg flex-col gap-2 px-5 pt-24 pb-8 md:max-w-5xl md:pt-8 md:pb-16">
        <!-- Hero -->
        <section class="relative flex flex-col items-center py-6 text-center md:py-10" aria-labelledby="hero-title">
            <div class="landing-glow pointer-events-none absolute inset-x-0 top-0 -z-10 mx-auto h-64 w-64 rounded-full"
                aria-hidden="true"></div>

            <span
                class="mb-5 inline-flex items-center gap-2 rounded-full border border-violet/40 bg-surface-alt px-3 py-1 shadow-[0_0_12px_rgba(139,92,246,0.25)]">
                <span class="h-1.5 w-1.5 rounded-full bg-tertiary shadow-[0_0_8px_#22D3EE]" aria-hidden="true"></span>
                <span
                    class="text-[11px] font-semibold uppercase tracking-wider text-tertiary">{{ $landing['hero']['badge'] }}</span>
            </span>

            <h1 id="hero-title"
                class="mb-3 max-w-xs font-sans text-3xl font-extrabold leading-tight tracking-tight text-white md:text-5xl">
                {{ $landing['hero']['title'] }}
            </h1>
            <p class="mb-6 max-w-xs text-sm text-muted md:max-w-md md:text-base">
                {{ $landing['hero']['subtitle'] }}
            </p>

            <div class="flex w-full max-w-xs flex-col gap-2.5">
                <a href="#danzas"
                    class="flex h-10 w-full items-center justify-center gap-1.5 rounded-xl border border-secondary/45 bg-secondary/[0.06] text-xs font-medium text-secondary shadow-[0_0_12px_rgba(251,191,36,0.1)] transition-colors hover:bg-secondary/10">
                    <span>{{ $landing['hero']['secondary_cta'] }}</span>
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_downward</span>
                </a>
            </div>

            <div class="mt-8 grid w-full max-w-sm grid-cols-3 gap-2.5">
                @foreach ($landing['hero']['stats'] as $stat)
                    <div
                        class="flex flex-col items-center rounded-xl border border-border/50 bg-surface-alt/80 px-2 py-2.5">
                        <span class="font-sans text-lg font-bold text-white">{{ $stat['value'] }}</span>
                        <span
                            class="mt-0.5 text-[10px] uppercase tracking-wider text-muted">{{ $stat['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- Elencos -->
        <section id="danzas" class="flex flex-col py-6 md:py-10" aria-labelledby="danzas-title">
            <div class="mb-4 flex items-end justify-between">
                <div>
                    <span
                        class="text-[11px] font-bold uppercase tracking-widest text-primary">{{ $landing['dances']['eyebrow'] }}</span>
                    <h2 id="danzas-title" class="font-sans text-xl font-bold text-white">
                        {{ $landing['dances']['title'] }}</h2>
                </div>
                <span class="text-xs text-muted">{{ $landing['dances']['count_label'] }}</span>
            </div>

            <div class="flex flex-col gap-3.5 md:grid md:grid-cols-3">
                @foreach ($landing['dances']['items'] as $dance)
                    <article
                        class="landing-dance-card flex items-center gap-3.5 rounded-2xl border border-violet/35 bg-surface-alt p-3">
                        <div class="h-24 w-24 shrink-0 overflow-hidden rounded-xl bg-surface">
                            <img src="{{ asset($dance['image']) }}" alt="{{ $dance['image_alt'] }}"
                                class="h-full w-full object-cover" loading="lazy" width="286" height="512">
                        </div>
                        <div class="flex min-w-0 flex-1 flex-col">
                            <div class="mb-1 flex items-center justify-between gap-2">
                                <h3 class="truncate font-sans text-base font-bold text-white">{{ $dance['name'] }}</h3>
                                <span
                                    class="shrink-0 rounded-full bg-primary/10 px-2 py-0.5 text-[10px] font-semibold text-primary">{{ $dance['tag'] }}</span>
                            </div>
                            <p class="mb-2 text-xs leading-relaxed text-muted">{{ $dance['description'] }}</p>
                            <div class="flex items-center justify-between text-[11px] text-muted">
                                <span class="flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[14px]"
                                        aria-hidden="true">schedule</span>
                                    {{ $dance['schedule'] }}
                                </span>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <!-- Testimonio -->
        <section class="py-5" aria-label="Testimonio de la comunidad">
            <div
                class="landing-testimonial flex flex-col gap-3 rounded-2xl border border-violet/35 bg-gradient-to-br from-surface-alt to-surface p-4">
                <div class="flex items-center justify-between">
                    <div class="landing-star-glow flex items-center gap-1 text-secondary">
                        @for ($i = 0; $i < 5; $i++)
                            <span class="material-symbols-outlined text-[16px]"
                                style="font-variation-settings: 'FILL' 1;" aria-hidden="true">star</span>
                        @endfor
                    </div>
                    <span class="text-[11px] text-muted">{{ $landing['testimonial']['source'] }}</span>
                </div>
                <p class="text-xs leading-relaxed text-text/90 italic">"{{ $landing['testimonial']['quote'] }}"</p>
                <div class="flex items-center gap-2 border-t border-border/50 pt-1">
                    <span
                        class="flex h-6 w-6 items-center justify-center rounded-full bg-primary/20 font-sans text-[10px] font-bold text-primary">
                        {{ $landing['testimonial']['initials'] }}
                    </span>
                    <span class="text-xs font-medium text-white">{{ $landing['testimonial']['author'] }} ·
                        {{ $landing['testimonial']['role'] }}</span>
                </div>
            </div>
        </section>

        <!-- Contacto: abre WhatsApp con el mensaje configurado en config/landing.php -->
        <section class="py-5" aria-labelledby="whatsapp-title">
            <div
                class="landing-testimonial flex flex-col items-start gap-4 rounded-2xl border border-primary/30 bg-surface-alt p-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <span
                        class="text-[11px] font-bold uppercase tracking-widest text-primary">{{ $landing['contact']['eyebrow'] }}</span>
                    <h2 id="whatsapp-title" class="font-sans text-lg font-bold text-white">
                        {{ $landing['contact']['title'] }}</h2>
                    <p class="mt-1 text-xs leading-relaxed text-muted">{{ $landing['contact']['description'] }}</p>
                </div>
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer"
                    class="btn-primary flex w-full items-center justify-center gap-2 text-sm md:w-auto md:shrink-0">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chat</span>
                    <span>{{ $landing['whatsapp_cta'] }}</span>
                </a>
            </div>
        </section>

        <section class="py-5" aria-labelledby="location-title">
            <div class="mb-4">
                <span class="text-[11px] font-bold uppercase tracking-widest text-primary">Ubicación</span>
                <h2 id="location-title" class="font-sans text-xl font-bold text-white">Visita nuestra localización
                </h2>
            </div>

            <div class="flex flex-col gap-3.5 md:grid md:grid-cols-2">
                <article class="landing-dance-card overflow-hidden rounded-2xl border border-violet/35 bg-surface-alt">
                    <iframe class="h-64 w-full border-0" title="Mapa de la sucursal Centro"
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d293.6602181510736!2d-66.17179978171347!3d-17.36216998987521!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x93e37445d3509491%3A0xfb50be62823c5a09!2sJRQH%2B38W%2C%20Cochabamba%2C%20Bolivia!5e0!3m2!1ses!2ses!4v1795730317374!5m2!1ses!2ses"
                        allowfullscreen loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
                    <div class="flex items-center gap-1.5 px-3.5 py-2.5 text-xs text-muted">
                        <span class="material-symbols-outlined text-[16px] text-primary"
                            aria-hidden="true">location_on</span>
                        <span class="font-medium text-white">Sucursal Centro</span>
                    </div>
                </article>

                <article class="landing-dance-card overflow-hidden rounded-2xl border border-violet/35 bg-surface-alt">
                    <iframe class="h-64 w-full border-0" title="Mapa de la sucursal Norte"
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3807.4806289528947!2d-66.15734052388713!3d-17.388707264232746!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x93e375000dbcdfb3%3A0x7fe5c6d6e99e36cd!2sBAFOLDANZ!5e0!3m2!1ses!2ses!4v1795730362181!5m2!1ses!2ses"
                        allowfullscreen loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
                    <div class="flex items-center gap-1.5 px-3.5 py-2.5 text-xs text-muted">
                        <span class="material-symbols-outlined text-[16px] text-primary"
                            aria-hidden="true">location_on</span>
                        <span class="font-medium text-white">Sucursal Norte</span>
                    </div>
                </article>
            </div>
        </section>
    </main>
</body>

</html>
