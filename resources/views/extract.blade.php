@extends('layouts.app')
@section('content')
<div class="mx-auto max-w-3xl">
    <h1 class="flex items-center gap-2.5 text-2xl font-bold tracking-tight"><x-icon name="shield-check" class="h-6 w-6 shrink-0 text-indigo-600 dark:text-indigo-400" /> Ekstrak &amp; Verifikasi</h1>
    <p class="mt-1.5 text-sm leading-relaxed text-slate-600 dark:text-slate-400">Upload <code class="rounded-md bg-slate-200/80 px-1.5 py-0.5 font-mono text-xs dark:bg-slate-800">stego.png</code>, masukkan kunci/passphrase yang sama seperti saat embed. Server membaca header LSB <code class="rounded-md bg-slate-200/80 px-1.5 py-0.5 font-mono text-xs dark:bg-slate-800">STGL</code> lalu memverifikasi integritas sebelum menampilkan pesan.</p>

    <form method="POST" action="{{ route('extract.store') }}" enctype="multipart/form-data" x-data="extractForm()" @submit="submitting = true" class="mt-6 space-y-5 rounded-[1.75rem] border border-slate-200 bg-white p-5 shadow-sm sm:p-6 dark:border-slate-800 dark:bg-slate-900/70 dark:shadow-none">
        @csrf
        <div>
            <label for="stego" class="text-sm font-semibold">Berkas stego.png</label>
            <input id="stego" type="file" name="stego" accept=".png,image/png" required @change="onStegoChange($event)" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
            <div x-show="stegoInfo" x-cloak class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 rounded-xl bg-indigo-50 px-3.5 py-2.5 text-xs text-indigo-950 ring-1 ring-inset ring-indigo-200 dark:bg-indigo-950/60 dark:text-indigo-100 dark:ring-indigo-800">
                <span class="font-semibold" x-text="stegoInfo?.name"></span>
                <span x-text="stegoInfo?.sizeLabel"></span>
                <span x-show="stegoInfo?.dimensions" x-text="stegoInfo?.dimensions"></span>
                <span x-show="stegoInfo?.tooLarge" class="font-semibold text-rose-700 dark:text-rose-300">Melebihi 5 MB - server akan menolak.</span>
            </div>
        </div>
        <div>
            <label for="secret" class="text-sm font-semibold">Passphrase / Private Key</label>
            <textarea id="secret" name="secret" rows="4" required class="mt-1.5 w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2.5 font-mono text-xs text-slate-900 placeholder:text-slate-500 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500" placeholder="Passphrase, PEM private key, atau JSON kunci ElGamal…"></textarea>
        </div>
        <button type="submit" :disabled="submitting" class="inline-flex items-center gap-2 rounded-full bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 disabled:cursor-wait disabled:opacity-70">
            <svg x-show="submitting" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z"></path></svg>
            <span x-text="submitting ? 'Memproses extract…' : 'Extract & Verifikasi'"></span>
            <span x-show="!submitting"><x-icon name="shield-check" class="h-4 w-4 shrink-0" /></span>
        </button>
    </form>

    <script>
    function extractForm() {
        return {
            submitting: false,
            stegoInfo: null,
            formatSize(bytes) {
                if (bytes < 1024) return bytes + ' B';
                if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
                return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
            },
            onStegoChange(event) {
                const file = event.target.files?.[0];
                if (!file) { this.stegoInfo = null; return; }
                const info = { name: file.name, sizeLabel: this.formatSize(file.size), dimensions: '', tooLarge: file.size > 5 * 1024 * 1024 };
                this.stegoInfo = info;
                const url = URL.createObjectURL(file);
                const img = new Image();
                img.onload = () => {
                    this.stegoInfo = { ...info, dimensions: img.naturalWidth + '×' + img.naturalHeight + ' px' };
                    URL.revokeObjectURL(url);
                };
                img.onerror = () => URL.revokeObjectURL(url);
                img.src = url;
            }
        };
    }
    </script>

    @if(isset($error))
        <div class="mt-4 rounded-[1.75rem] border border-rose-300 bg-rose-100 p-5 text-sm text-rose-900 dark:border-rose-800 dark:bg-rose-950 dark:text-rose-200">
            <div class="flex flex-wrap items-center gap-2">
                <x-icon name="x-circle" class="h-5 w-5 shrink-0" />
                <p class="flex-1 font-semibold">Ekstraksi ditolak - integritas tidak terverifikasi.</p>
                @if(isset($profile) && isset($algorithm))
                    <span class="rounded-full bg-rose-600/15 px-2.5 py-1 font-mono text-[11px] dark:bg-black/40">{{ $profile }} / {{ $algorithm }}</span>
                @endif
            </div>
            <p class="mt-2 leading-relaxed">{{ $error }}</p>
        </div>
    @endif
    @if(isset($message))
        <div class="mt-4 rounded-[1.75rem] border border-emerald-300 bg-emerald-100 p-5 text-emerald-900 dark:border-emerald-700 dark:bg-emerald-950 dark:text-emerald-100">
            <div class="flex flex-wrap items-center gap-2">
                <x-icon name="shield-check" class="h-5 w-5 shrink-0" />
                <p class="flex-1 text-sm font-semibold">Integritas terverifikasi - pesan asli ({{ $profile }} / {{ $algorithm }}):</p>
                <span class="rounded-full bg-emerald-700 px-2.5 py-1 text-[11px] font-semibold text-white dark:bg-black/40">verified</span>
            </div>
            <pre class="mt-3 whitespace-pre-wrap rounded-2xl bg-white/70 p-4 font-mono text-sm leading-relaxed dark:bg-black/50">{{ $message }}</pre>
        </div>
    @endif
</div>
@endsection
