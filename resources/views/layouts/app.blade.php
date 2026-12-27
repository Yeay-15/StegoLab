<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <script>
        // Apply stored/system theme before first paint to avoid flash.
        (function () {
            try {
                var stored = localStorage.getItem('stegolab-theme');
                var dark = stored ? stored === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.classList.toggle('dark', dark);
            } catch (e) { /* keep default dark */ }
        })();
    </script>
    <title>{{ $title ?? 'StegoLab' }} - StegoLab</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased dark:bg-[#05070d] dark:text-slate-100" x-data>
    @php
        $navItems = [
            ['home', 'Beranda', 'home'],
            ['embed.create', 'Embed', 'arrow-up-tray'],
            ['extract.create', 'Extract', 'shield-check'],
            ['lab.index', 'Lab', 'beaker'],
            ['history.index', 'History', 'clock'],
            ['docs', 'Docs', 'book-open'],
            ['kelompok', 'Kelompok', 'users'],
        ];
        $isActive = fn (string $name) => request()->routeIs($name) || ($name === 'embed.create' && request()->routeIs('embed.*'));
    @endphp
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur dark:border-slate-800 dark:bg-[#0b1220]/95">
        <nav x-data="{ mobileOpen: false }" @keydown.escape.window="mobileOpen = false" @resize.window="if (window.innerWidth >= 768) mobileOpen = false" class="mx-auto max-w-6xl px-4 py-2.5">
            <div class="flex items-center gap-2">
                <a href="{{ route('home') }}" class="flex shrink-0 items-center" aria-label="StegoLab - Beranda">
                    <x-logo class="h-9" />
                </a>
                <div class="ml-auto hidden items-center gap-1 text-sm md:flex">
                    @foreach ($navItems as [$routeName, $label, $icon])
                        <a href="{{ route($routeName) }}" @if ($isActive($routeName)) aria-current="page" @endif @class([
                            'shrink-0 whitespace-nowrap rounded-full px-3 py-1.5 font-semibold transition',
                            'bg-indigo-600 text-white shadow-sm hover:bg-indigo-500' => $isActive($routeName),
                            'text-slate-700 hover:bg-slate-200 hover:text-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-white' => ! $isActive($routeName),
                        ])>{{ $label }}</a>
                    @endforeach
                </div>

                <button type="button" role="switch" data-theme-toggle onclick="toggleTheme()" aria-checked="false" aria-label="Mode gelap" title="Ganti tema" class="group ml-auto inline-flex h-11 shrink-0 items-center rounded-full px-1 focus-visible:outline-none md:ml-2">
                    <span class="relative flex h-8 w-14 items-center justify-between rounded-full bg-slate-200 px-2 ring-1 ring-inset ring-slate-300 transition-colors duration-200 group-focus-visible:ring-2 group-focus-visible:ring-indigo-500 dark:bg-indigo-950 dark:ring-indigo-800">
                        <x-icon name="sun" class="h-3.5 w-3.5 text-slate-500 dark:text-indigo-300" />
                        <x-icon name="moon" class="h-3.5 w-3.5 text-slate-500 dark:text-indigo-300" />
                        <span class="absolute left-1 top-1 flex h-6 w-6 items-center justify-center rounded-full bg-white shadow-md transition-transform duration-300 ease-out motion-reduce:transition-none dark:translate-x-6 dark:bg-indigo-500">
                            <x-icon name="sun" class="h-3.5 w-3.5 text-amber-500 dark:hidden" />
                            <x-icon name="moon" class="hidden h-3.5 w-3.5 text-white dark:block" />
                        </span>
                    </span>
                </button>

                <button type="button" @click="mobileOpen = ! mobileOpen" :aria-expanded="mobileOpen.toString()" aria-controls="mobile-menu" :aria-label="mobileOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi'" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-700 transition hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-100 dark:hover:bg-slate-800 md:hidden" :class="mobileOpen && 'bg-slate-100 dark:bg-slate-800'">
                    <x-icon name="bars-3" class="h-6 w-6" x-show="! mobileOpen" />
                    <x-icon name="x" class="h-6 w-6" x-show="mobileOpen" x-cloak />
                </button>
            </div>

            <div x-show="mobileOpen" x-cloak x-transition.opacity.duration.150ms @click="mobileOpen = false" class="absolute inset-x-0 top-full h-dvh bg-slate-950/40 md:hidden" aria-hidden="true"></div>

            <div id="mobile-menu" x-show="mobileOpen" x-cloak
                x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-2"
                class="absolute inset-x-3 top-full mt-2 max-h-[calc(100dvh-5rem)] overflow-y-auto rounded-2xl border border-slate-200 bg-white p-2 shadow-xl dark:border-slate-700 dark:bg-slate-900 md:hidden">
                <div class="flex flex-col gap-0.5">
                    @foreach ($navItems as [$routeName, $label, $icon])
                        <a href="{{ route($routeName) }}" @if ($isActive($routeName)) aria-current="page" @endif @click="mobileOpen = false" @class([
                            'flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500',
                            'bg-indigo-50 font-semibold text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-200' => $isActive($routeName),
                            'font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' => ! $isActive($routeName),
                        ])>
                            <x-icon :name="$icon" class="h-5 w-5 shrink-0" />
                            <span class="flex-1">{{ $label }}</span>
                            @if ($isActive($routeName))
                                <span class="h-1.5 w-1.5 rounded-full bg-indigo-600 dark:bg-indigo-300" aria-hidden="true"></span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        </nav>
    </header>
    <main class="mx-auto max-w-6xl px-4 py-8">
        @if (session('success'))
            <div x-data="{ show: true }" x-show="show" class="mb-4 flex items-start gap-2.5 rounded-full border border-emerald-300 bg-emerald-100 px-4 py-2.5 text-sm text-emerald-900 dark:border-emerald-700 dark:bg-emerald-950 dark:text-emerald-200">
                <x-icon name="check-circle" class="mt-0.5 h-4 w-4 shrink-0" />
                <span class="flex-1">{{ session('success') }}</span>
                <button type="button" @click="show = false" aria-label="Tutup pesan" class="opacity-70 hover:opacity-100"><x-icon name="x" class="h-4 w-4" /></button>
            </div>
        @endif
        @if (session('error'))
            <div x-data="{ show: true }" x-show="show" class="mb-4 flex items-start gap-2.5 rounded-2xl border border-rose-300 bg-rose-100 px-4 py-3 text-sm text-rose-900 dark:border-rose-800 dark:bg-rose-950 dark:text-rose-200">
                <x-icon name="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
                <span class="flex-1">{{ session('error') }}</span>
                <button type="button" @click="show = false" aria-label="Tutup pesan" class="opacity-70 hover:opacity-100"><x-icon name="x" class="h-4 w-4" /></button>
            </div>
        @endif
        @if ($errors->any())
            <div x-data="{ show: true }" x-show="show" class="mb-4 flex items-start gap-2.5 rounded-2xl border border-rose-300 bg-rose-100 px-4 py-3 text-sm text-rose-900 dark:border-rose-800 dark:bg-rose-950 dark:text-rose-200">
                <x-icon name="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
                <div class="flex-1">
                    <p class="font-semibold">Periksa kembali input berikut sebelum mengirim:</p>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
                <button type="button" @click="show = false" aria-label="Tutup pesan" class="opacity-70 hover:opacity-100"><x-icon name="x" class="h-4 w-4" /></button>
            </div>
        @endif
        {{ $slot ?? '' }}
        @yield('content')
    </main>
    <footer class="border-t border-slate-300 py-6 text-center text-xs leading-relaxed text-slate-600 dark:border-slate-800 dark:text-slate-300">
        StegoLab - UAS Kriptografi &amp; Steganografi. Stateless secrets: private key/passphrase tidak pernah disimpan di DB/log.
    </footer>
</body>
</html>
