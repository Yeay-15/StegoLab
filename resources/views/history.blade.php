@extends('layouts.app')
@section('content')
<h1 class="flex items-center gap-2.5 text-2xl font-bold tracking-tight"><x-icon name="clock" class="h-6 w-6 shrink-0 text-indigo-600 dark:text-indigo-400" /> Riwayat Simulasi</h1>
<p class="mt-1.5 text-sm text-slate-600 dark:text-slate-400">Log dari <code class="rounded-md bg-slate-200/80 px-1.5 py-0.5 font-mono text-xs dark:bg-slate-800">stego_logs</code> - tanpa kunci/passphrase/pesan.</p>

<div class="mt-5 flex flex-col gap-3 lg:flex-row lg:flex-wrap lg:items-end">
    <form method="GET" class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end">
        <div class="flex w-full flex-col gap-1.5 sm:w-44">
            <label for="filter-profile" class="block text-xs font-semibold leading-none text-slate-600 dark:text-slate-300">Profil</label>
            <x-select-dropdown name="profile" id="filter-profile" placeholder="Semua">
                <option value="">Semua</option><option value="modern" @selected(request('profile') === 'modern')>modern</option><option value="session" @selected(request('profile') === 'session')>session</option><option value="edu" @selected(request('profile') === 'edu')>edu</option>
            </x-select-dropdown>
        </div>
        <div class="flex w-full flex-col gap-1.5 sm:w-44">
            <label for="filter-status" class="block text-xs font-semibold leading-none text-slate-600 dark:text-slate-300">Status</label>
            <x-select-dropdown name="status" id="filter-status" placeholder="Semua">
                <option value="">Semua</option><option value="success" @selected(request('status') === 'success')>success</option><option value="verified" @selected(request('status') === 'verified')>verified</option><option value="rejected" @selected(request('status') === 'rejected')>rejected</option>
            </x-select-dropdown>
        </div>
        <div class="flex gap-2">
            <button class="inline-flex h-11 flex-1 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-xl bg-slate-200 px-4 text-sm font-semibold leading-snug text-slate-800 transition hover:bg-slate-300 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700 sm:flex-none"><x-icon name="funnel" class="h-4 w-4 shrink-0" /> Filter</button>
            <a href="{{ route('history.export', request()->only(['profile','status'])) }}" class="inline-flex h-11 flex-1 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-xl bg-slate-200 px-4 text-sm font-semibold leading-snug text-slate-800 transition hover:bg-slate-300 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700 sm:flex-none"><x-icon name="arrow-down-tray" class="h-4 w-4 shrink-0" /> Export CSV</a>
        </div>
    </form>
    <div x-data="{ confirmOpen: false, deleting: false, closeModal() { if (! this.confirmOpen) return; this.confirmOpen = false; document.getElementById('delete-history-trigger')?.focus(); } }" class="shrink-0 self-end whitespace-nowrap lg:ml-auto lg:pb-4">
        <button type="button" id="delete-history-trigger" @click="confirmOpen = true; $nextTick(() => document.getElementById('cancel-delete-history')?.focus())" class="inline-flex items-center gap-1.5 text-sm font-semibold text-rose-700 hover:text-rose-600 dark:text-rose-300 dark:hover:text-rose-200"><x-icon name="trash" class="h-4 w-4 shrink-0" /> Hapus semua riwayat</button>

        <form id="delete-history-form" method="POST" action="{{ route('history.destroy') }}" class="hidden" @submit="deleting = true">
            @csrf @method('DELETE')
        </form>

        <template x-teleport="body">
            <div x-show="confirmOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="delete-history-title">
                <div class="absolute inset-0" @click="closeModal()" @keydown.escape.window="closeModal()"></div>
                <div x-show="confirmOpen" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95" class="relative w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-700 dark:bg-slate-900">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300"><x-icon name="alert-triangle" class="h-5 w-5" /></span>
                        <div class="min-w-0">
                            <h2 id="delete-history-title" class="font-bold">Hapus semua riwayat?</h2>
                            <p class="mt-1.5 text-sm leading-relaxed text-slate-600 dark:text-slate-300">Semua log pada stego_logs akan dihapus permanen. Data kunci atau pesan rahasia tidak tersimpan di riwayat.</p>
                        </div>
                    </div>                    <div class="mt-6 flex flex-wrap items-center justify-end gap-2">
                        <button type="button" id="cancel-delete-history" @click="closeModal()" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 shadow-sm transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:shadow-none dark:hover:bg-slate-700/70">Batal</button>
                        <button type="submit" form="delete-history-form" :disabled="deleting" class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 disabled:cursor-wait disabled:opacity-70">
                            <svg x-show="deleting" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z"></path></svg>
                            <span x-text="deleting ? 'Menghapus...' : 'Ya, Hapus Semua'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>

@if ($logs->isEmpty())
<div class="mt-5 rounded-[1.75rem] border border-slate-200 bg-white px-4 py-10 text-center text-sm text-slate-500 shadow-sm dark:border-slate-800 dark:bg-slate-900/70 dark:text-slate-400 dark:shadow-none">Belum ada log. Coba embed/extract dulu.</div>
@else
<div class="mt-5 overflow-x-auto rounded-[1.75rem] border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900/70 dark:shadow-none">
    <table class="w-full min-w-[760px] whitespace-nowrap text-sm">
        <thead class="bg-slate-100 text-left text-xs uppercase tracking-wide text-slate-600 dark:bg-slate-800/80 dark:text-slate-300">
            <tr>
                <th class="px-4 py-3 font-semibold">Waktu</th><th class="px-4 py-3 font-semibold">Operasi</th><th class="px-4 py-3 font-semibold">Profil</th><th class="px-4 py-3 font-semibold">Algoritma</th><th class="px-4 py-3 font-semibold">Payload</th><th class="px-4 py-3 font-semibold">PSNR</th><th class="px-4 py-3 font-semibold">Proses</th><th class="px-4 py-3 font-semibold">Status</th>
            </tr>
        </thead>
        <tbody>
        @foreach ($logs as $log)
            <tr class="border-t border-slate-200 dark:border-slate-800">
                <td class="px-4 py-3 font-mono text-xs text-slate-500 dark:text-slate-400">{{ optional($log->created_at)->format('d M Y H:i') }}</td>
                <td class="px-4 py-3 capitalize">{{ $log->operation }}</td>
                <td class="px-4 py-3 font-mono text-xs">{{ $log->profile }}</td>
                <td class="px-4 py-3 font-mono text-xs">{{ $log->algorithm }}</td>
                <td class="px-4 py-3">{{ $log->payload_bytes }} B</td>
                <td class="px-4 py-3">{{ $log->psnr_db === null ? '-' : number_format($log->psnr_db, 2).' dB' }}</td>
                <td class="px-4 py-3">{{ $log->process_time_ms }} ms</td>
                <td class="px-4 py-3"><span @class(['inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-medium', 'bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-300' => $log->status !== 'rejected', 'bg-rose-100 text-rose-900 dark:bg-rose-950 dark:text-rose-300' => $log->status === 'rejected'])>{{ $log->status }}</span></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endif
<div class="mt-3 flex flex-wrap items-center justify-between gap-3 text-sm text-slate-600 dark:text-slate-300">
    <span>Menampilkan {{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }} dari {{ $logs->total() }} log</span>
    <span class="stego-pagination">{{ $logs->links() }}</span>
</div>
@endsection
