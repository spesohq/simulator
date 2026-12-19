@php
    $tryItOut = route('home', [
        'url' => 'https://birthreg.speso.co/ussd',
        'method' => 'post',
        'network' => 'mtn',
        'phone' => '0544909090',
        'aggregator' => 'nalo',
        'ussd' => '*920*28#',
    ]);

    $navLinks = [
        ['Simulator', route('home'), request()->routeIs('home'), false],
        ['How it works', route('how-it-works'), request()->routeIs('how-it-works'), false],
        ['FAQ', route('faq'), request()->routeIs('faq'), false],
        ['Docs', 'https://docs.speso.co', false, true],
        ['GitHub', 'https://github.com/spesohq/simulator', false, true],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#ffffff">
        <meta name="format-detection" content="telephone=no">

        <title>@yield('title') · Speso</title>
        <meta name="description" content="@yield('description')">
        <meta name="keywords" content="USSD Simulator, Speso, Laravel USSD, Livewire, USSD testing, USSD applications, telecom, Africa fintech, mobile simulator">

        <link rel="icon" href="{{ asset('img/speso-icon.png') }}" type="image/png">
        <link rel="apple-touch-icon" href="{{ asset('img/speso-icon.png') }}">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap">

        @vite(['resources/css/app.css', 'resources/js/simulator.js'])

        @livewireStyles
    </head>
    <body class="flex min-h-full flex-col @hasSection('workspace') lg:h-dvh lg:overflow-hidden @endif" x-data="{ menuOpen: false }" x-on:keydown.escape.window="menuOpen = false">
        <a href="#main" class="btn-primary sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60]">
            Skip to content
        </a>

        <header class="sticky top-0 z-50 border-b border-ink/[0.07] bg-white">
            <div class="flex h-14 items-center gap-4 px-4 sm:px-6">
                <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-3" aria-label="Speso USSD Simulator home">
                    <img src="{{ asset('img/speso-logo.png') }}" alt="Speso" width="104" height="28" class="h-6 w-auto">
                    <span class="h-5 w-px bg-ink/10" aria-hidden="true"></span>
                    <span class="text-sm font-medium text-ink">USSD Simulator</span>
                </a>

                <nav class="ml-auto hidden items-center gap-2 text-sm md:flex" aria-label="Main">
                    @foreach ($navLinks as [$label, $href, $active, $external])
                        <a href="{{ $href }}" @if ($active) aria-current="page" @endif
                            @if ($external) target="_blank" rel="noreferrer" @endif
                            class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 font-medium transition hover:bg-ink/5 {{ $active ? 'bg-grape-soft text-grape' : 'text-ink-soft hover:text-ink' }}">
                            {{ $label }}
                            @if ($external)
                                <x-icon name="send" :size="12" class="text-ink-mute" />
                                <span class="sr-only">(opens in a new tab)</span>
                            @endif
                        </a>
                    @endforeach

                    <a href="{{ $tryItOut }}" class="ml-4 rounded-full bg-grape px-4 py-1.5 font-medium text-white transition hover:bg-grape-deep">Load example</a>
                </nav>

                <button type="button" x-on:click="menuOpen = ! menuOpen" x-bind:aria-expanded="menuOpen" aria-controls="mobile-menu"
                    class="ml-auto flex size-9 items-center justify-center rounded-full text-ink transition hover:bg-ink/5 md:hidden">
                    <span class="sr-only">Toggle menu</span>
                    <svg width="18" height="14" viewBox="0 0 18 14" fill="none" aria-hidden="true">
                        <path d="M1 1h16M1 7h16M1 13h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </button>
            </div>

            <div id="mobile-menu" x-cloak x-show="menuOpen" x-transition.opacity x-on:click.outside="menuOpen = false"
                class="absolute inset-x-0 top-full border-b border-ink/[0.07] bg-white p-3 shadow-[0_24px_50px_-24px_rgba(28,28,30,0.35)] md:hidden">
                <ul class="text-sm font-medium">
                    @foreach ($navLinks as [$label, $href, $active, $external])
                        <li>
                            <a href="{{ $href }}" @if ($external) target="_blank" rel="noreferrer" @endif
                                class="flex items-center justify-between rounded-xl px-3 py-2.5 transition hover:bg-cream {{ $active ? 'text-grape' : 'text-ink' }}">
                                {{ $label }}
                                @if ($external)
                                    <x-icon name="send" :size="14" class="text-ink-mute" />
                                    <span class="sr-only">(opens in a new tab)</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ $tryItOut }}" class="btn-primary mt-2 w-full py-2.5">Load example</a>
            </div>
        </header>

        <main id="main" class="flex min-h-0 flex-1 flex-col">
            @yield('content')
        </main>

        <footer class="border-t border-ink/[0.07] bg-white">
            <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-1 px-4 py-3 text-xs text-ink-mute sm:px-6">
                <p>Open source under the <a href="https://github.com/spesohq/simulator/blob/main/LICENSE.md" target="_blank" rel="noreferrer" class="underline decoration-ink/25 underline-offset-[3px] transition hover:text-ink hover:decoration-ink">MIT License</a></p>
                <p>&copy; {{ date('Y') }} <a href="https://speso.co" target="_blank" rel="noreferrer" class="underline decoration-ink/25 underline-offset-[3px] transition hover:text-ink hover:decoration-ink">Speso Technologies Limited</a></p>
            </div>
        </footer>

        @livewireScripts
    </body>
</html>
