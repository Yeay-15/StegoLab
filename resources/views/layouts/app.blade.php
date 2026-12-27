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
    <header class="sticky top-0 z-10 border-b border-slate-200 bg-white/85 backdrop-blur dark:border-slate-800 dark:bg-[#0b1220]/90">
        <nav class="nav-scroll mx-auto flex max-w-6xl flex-nowrap items-center gap-3 overflow-x-auto px-4 py-3">
            <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-3" aria-label="StegoLab - Beranda">
                <x-logo class="h-9" />
            </a>
            <div class="ml-auto flex flex-nowrap items-center gap-2 text-sm">
                @foreach ([['home', 'Beranda'], ['embed.create', 'Embed'], ['extract.create', 'Extract'], ['lab.index', 'Lab'], ['history.index', 'History'], ['docs', 'Docs'], ['kelompok', 'Kelompok']] as [$routeName, $label])
                    <a href="{{ route($routeName) }}" @class([
                        'shrink-0 whitespace-nowrap rounded-full px-3.5 py-1.5 font-semibold transition',
                        'bg-indigo-600 text-white shadow-sm hover:bg-indigo-500' => request()->routeIs($routeName) || ($routeName === 'embed.create' && request()->routeIs('embed.*')),
                        'text-slate-700 hover:bg-slate-200 hover:text-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-white' => !(request()->routeIs($routeName) || ($routeName === 'embed.create' && request()->routeIs('embed.*'))),
                    ])>{{ $label }}</a>
                @endforeach
                <button type="button" onclick="toggleTheme()" aria-label="Ganti tema gelap/terang" class="ml-1 inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full bg-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-800 transition hover:bg-slate-300 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700">
                    <span class="dark:hidden inline-flex items-center gap-1.5"><x-icon name="moon" class="h-3.5 w-3.5" /> Gelap</span>
                    <span class="hidden dark:inline-flex items-center gap-1.5"><x-icon name="sun" class="h-3.5 w-3.5" /> Terang</span>
                </button>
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
