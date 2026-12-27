@extends('layouts.app')
@section('content')
<div class="space-y-10">
    <section class="rounded-[2rem] border border-slate-200 bg-gradient-to-br from-white to-indigo-50 p-6 shadow-sm sm:p-8 dark:border-slate-800 dark:from-slate-900 dark:to-[#0b1220] dark:shadow-none">
        <h1 class="max-w-3xl text-3xl font-bold leading-tight tracking-tight sm:text-4xl">StegoLab - Embed Pesan ke PNG dengan 12 Sub-Materi Kripto</h1>
        <p class="mt-3 max-w-3xl text-sm leading-relaxed text-slate-600 dark:text-slate-400">Aplikasi web steganografi hibrida yang menyatukan 12 metode kriptografi ke dalam satu alur embed dan extract citra PNG (LSB) dengan header STGL.</p>
        <div class="mt-6 flex flex-wrap gap-2.5">
            <a href="{{ route('embed.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">Mulai Embed <x-icon name="arrow-right" class="h-4 w-4 shrink-0" /></a>
            <a href="{{ route('extract.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition hover:border-slate-400 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:shadow-none dark:hover:border-slate-600 dark:hover:bg-slate-700/70"><x-icon name="key" class="h-4 w-4 shrink-0" /> Extract</a>
            <a href="{{ route('lab.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-indigo-200 bg-indigo-50 px-5 py-2.5 text-sm font-semibold text-indigo-900 shadow-sm transition hover:border-indigo-300 hover:bg-indigo-100 dark:border-indigo-800 dark:bg-indigo-950/50 dark:text-indigo-200 dark:shadow-none dark:hover:border-indigo-700 dark:hover:bg-indigo-950"><x-icon name="beaker" class="h-4 w-4 shrink-0 text-indigo-600 dark:text-indigo-300" /> Lab Uji 1 Piksel</a>
        </div>
    </section>

    @foreach ($catalog as $profileKey => $profile)
        <section>
            <h2 class="text-lg font-bold">{{ $profile['label'] }}</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($profile['algorithms'] as $algoKey => $algo)
                    @php
                        $algoIcons = [
                            'aes-256-gcm' => 'shield-check', 'chacha20-poly1305' => 'sparkles', 'rsa-oaep' => 'key-round', 'sha256' => 'finger-print',
                            'twofish' => 'squares-2x2', 'salsa20' => 'bolt', 'ecdh' => 'arrows-right-left', 'ecc-secp256r1' => 'cpu-chip',
                            'des-cbc' => 'lock-closed', 'rc4' => 'queue-list', 'elgamal' => 'scale', 'hmac-sha256' => 'check-badge',
                        ];
                        $algoColors = [
                            'aes-256-gcm' => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300',
                            'chacha20-poly1305' => 'bg-sky-100 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300',
                            'rsa-oaep' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
                            'sha256' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
                            'twofish' => 'bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-300',
                            'salsa20' => 'bg-cyan-100 text-cyan-700 dark:bg-cyan-500/15 dark:text-cyan-300',
                            'ecdh' => 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300',
                            'ecc-secp256r1' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
                            'des-cbc' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-500/15 dark:text-yellow-300',
                            'rc4' => 'bg-orange-100 text-orange-700 dark:bg-orange-500/15 dark:text-orange-300',
                            'elgamal' => 'bg-green-100 text-green-700 dark:bg-green-500/15 dark:text-green-300',
                            'hmac-sha256' => 'bg-slate-200 text-slate-700 dark:bg-slate-500/20 dark:text-slate-200',
                        ];
                    @endphp
                    <a href="{{ route('embed.create', ['profile'=>$profileKey,'algorithm'=>$algoKey]) }}" class="group flex items-start gap-3 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-indigo-400 hover:shadow-md dark:border-slate-800 dark:bg-slate-900/70 dark:shadow-none dark:hover:border-indigo-500">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $algoColors[$algoKey] ?? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' }}"><x-icon :name="$algoIcons[$algoKey] ?? 'lock-closed'" class="h-5 w-5 shrink-0" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold leading-snug group-hover:text-indigo-600 dark:group-hover:text-indigo-300">{{ $algo['label'] }}</span>
                            <span class="mt-1.5 line-clamp-3 block text-[13px] leading-relaxed text-slate-500 dark:text-slate-400">{{ $algo['description'] }}</span>
                        </span>
                        <x-icon name="chevron-right" class="h-5 w-5 shrink-0 self-center text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-indigo-500 dark:text-slate-600 dark:group-hover:text-indigo-300" />
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach

    <div>
        <section class="rounded-[1.75rem] border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900/70 dark:shadow-none">
            <div class="flex items-center justify-between">
                <h2 class="font-bold">Operasi Terakhir</h2>
                <a href="{{ route('history.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-indigo-600 hover:text-indigo-500 dark:text-indigo-300">Lihat semua <x-icon name="arrow-right" class="h-3.5 w-3.5" /></a>
            </div>
            @if ($recentLogs->isNotEmpty())
                <div class="mt-4 overflow-x-auto rounded-2xl border border-slate-200 dark:border-slate-800">
                    <table class="w-full min-w-[440px] whitespace-nowrap text-sm">
                        <thead class="bg-slate-100 text-left text-xs uppercase tracking-wide text-slate-600 dark:bg-slate-800/80 dark:text-slate-300">
                            <tr><th class="px-3 py-2.5 font-semibold whitespace-nowrap">Operasi</th><th class="px-3 py-2.5 font-semibold whitespace-nowrap">Profil/Algoritma</th><th class="px-3 py-2.5 font-semibold whitespace-nowrap">Status</th><th class="px-3 py-2.5 font-semibold whitespace-nowrap">Waktu</th></tr>
                        </thead>
                        <tbody>
                        @foreach ($recentLogs as $log)
                            <tr class="border-t border-slate-200 dark:border-slate-800">
                                <td class="whitespace-nowrap px-3 py-2.5 capitalize">{{ $log->operation }}</td>
                                <td class="whitespace-nowrap px-3 py-2.5 font-mono text-xs text-slate-600 dark:text-slate-300">{{ $log->profile }} / {{ $log->algorithm }}</td>
                                <td class="whitespace-nowrap px-3 py-2.5"><span @class(['inline-flex whitespace-nowrap rounded-full px-2 py-0.5 text-[11px] font-medium', 'bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-300' => $log->status !== 'rejected', 'bg-rose-100 text-rose-900 dark:bg-rose-950 dark:text-rose-300' => $log->status === 'rejected'])>{{ $log->status }}</span></td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-slate-600 dark:text-slate-300">{{ optional($log->created_at)->diffForHumans() }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">Belum ada operasi. Mulai dari halaman Embed.</p>
            @endif
        </section>
    </div>
</div>
@endsection
