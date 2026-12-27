@extends('layouts.app')
@section('content')
<div class="space-y-12">
    <section class="text-center">
        <h1 class="text-center text-2xl font-bold leading-snug tracking-tight sm:text-3xl">
            <x-icon name="users" class="mr-2 inline-block h-7 w-7 shrink-0 align-[-0.18em] text-indigo-600 dark:text-indigo-400" />Kelompok 5 - Kriptografi dan Steganografi
        </h1>
        <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">Kelas A1 · Teknik Informatika · Universitas Malikussaleh</p>
    </section>

    <section>
        <h2 class="text-lg font-bold">Anggota Kelompok</h2>
        <div class="mt-4 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-5">
            @foreach ($members as $index => $member)
                @php
                    $initials = collect(explode(' ', $member['name']))
                        ->map(fn ($word) => strtoupper(mb_substr($word, 0, 1)))
                        ->take(2)->implode('');
                    $photoPath = ! empty($member['photo']) ? public_path($member['photo']) : null;
                    $gradients = [
                        'from-indigo-500 to-violet-500', 'from-sky-500 to-cyan-500', 'from-emerald-500 to-teal-500',
                        'from-amber-500 to-orange-500', 'from-rose-500 to-pink-500',
                    ];
                @endphp
                <article class="flex h-full flex-col items-center rounded-2xl border border-slate-200 bg-white p-5 text-center shadow-sm dark:border-slate-800 dark:bg-slate-900/70 dark:shadow-none">
                    @if ($photoPath && file_exists($photoPath))
                        <img src="{{ asset($member['photo']) }}" alt="Foto {{ $member['name'] }}" class="mx-auto h-20 w-20 rounded-full object-cover ring-2 ring-indigo-500/20">
                    @else
                        <span aria-hidden="true" class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-gradient-to-br text-xl font-bold text-white {{ $gradients[$index % count($gradients)] }}">{{ $initials }}</span>
                    @endif
                    <h3 class="mt-3.5 flex-1 text-sm font-bold leading-snug">{{ $member['name'] }}</h3>
                    <p class="mt-2 font-mono text-xs text-slate-600 dark:text-slate-300">NIM {{ $member['nim'] }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section id="jurnal" class="scroll-mt-28" x-data="{ viewerOpen: false, viewerUrl: '', viewerTitle: '' }">
        <h2 class="text-lg font-bold">Arsip Jurnal</h2>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Tiga jurnal yang menjadi dasar 12 metode StegoLab, beserta berkas PDF-nya.</p>

        <div class="mt-5 space-y-4">
            @foreach ($journals as $journal)
                <article id="{{ $journal['slug'] }}" class="scroll-mt-28 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900/70 dark:shadow-none sm:p-6">
                    <div class="flex flex-wrap items-start gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300"><x-icon name="document-text" class="h-5 w-5 shrink-0" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600 dark:text-indigo-300">{{ str_replace('jurnal-', 'Jurnal ', $journal['slug']) }}</p>
                            <h3 class="mt-1 font-bold leading-snug">{{ $journal['title'] }}</h3>
                        </div>
                        @if ($journal['available'])
                            <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-medium text-emerald-900 dark:bg-emerald-950 dark:text-emerald-300"><x-icon name="check" class="h-3 w-3 shrink-0" /> PDF tersedia</span>
                        @endif
                    </div>

                    <p class="mt-3.5 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Metode terkait</p>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach ($journal['methods'] as $method)
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 font-mono text-[11px] text-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ $method }}</span>
                        @endforeach
                    </div>

                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        @if ($journal['available'])
                            <button type="button" @click="viewerUrl = '{{ route('kelompok.jurnal.view', $journal['slug']) }}'; viewerTitle = '{{ addslashes($journal['title']) }}'; viewerOpen = true" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition hover:border-slate-400 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:shadow-none dark:hover:border-slate-600 dark:hover:bg-slate-700/70"><x-icon name="book-open" class="h-4 w-4 shrink-0" /> Lihat PDF</button>
                            <a href="{{ route('kelompok.jurnal.download', $journal['slug']) }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500"><x-icon name="arrow-down-tray" class="h-4 w-4 shrink-0" /> Download PDF</a>
                        @else
                            <span class="inline-flex cursor-not-allowed items-center gap-2 rounded-xl bg-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-500 dark:bg-slate-800 dark:text-slate-500" aria-disabled="true"><x-icon name="arrow-down-tray" class="h-4 w-4 shrink-0" /> Download PDF</span>
                            <span class="ml-2 text-xs text-slate-500 dark:text-slate-400">Segera tersedia</span>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        <div x-show="viewerOpen" x-cloak @keydown.escape.window="viewerOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-slate-950/70 backdrop-blur-sm" @click="viewerOpen = false"></div>
            <div x-show="viewerOpen" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95" class="relative flex h-[85vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900">
                <div class="flex items-center gap-3 border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                    <h3 class="min-w-0 flex-1 truncate text-sm font-semibold" x-text="viewerTitle"></h3>
                    <a :href="viewerUrl" target="_blank" rel="noopener" class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">Buka di tab baru <x-icon name="arrow-right" class="h-4 w-4 shrink-0" /></a>
                    <button type="button" @click="viewerOpen = false" aria-label="Tutup pratinjau PDF" class="shrink-0 rounded-lg p-1.5 text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100"><x-icon name="x" class="h-5 w-5" /></button>
                </div>
                <template x-if="viewerOpen">
                    <iframe :src="viewerUrl" title="Pratinjau PDF jurnal" class="min-h-0 flex-1 w-full bg-slate-100 dark:bg-slate-950"></iframe>
                </template>
            </div>
        </div>
    </section>
</div>
@endsection
