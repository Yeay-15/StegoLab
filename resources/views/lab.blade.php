@extends('layouts.app')
@section('content')
<div class="mx-auto max-w-5xl">
    <h1 class="flex items-center gap-2.5 text-2xl font-bold tracking-tight"><x-icon name="beaker" class="h-6 w-6 shrink-0 text-indigo-600 dark:text-indigo-400" /> Lab - Perbandingan &amp; Uji Negatif (Ubah 1 Piksel)</h1>
    <p class="mt-1.5 text-sm leading-relaxed text-slate-600 dark:text-slate-400">Embed cover di sesi ini, bandingkan cover vs stego, lalu klik “Ubah 1 Piksel” untuk membuktikan ekstraksi berikutnya <strong class="font-semibold text-rose-600 dark:text-rose-300">ditolak</strong> karena verifikasi integritas (AEAD/HMAC/SHA-256) gagal.</p>

    <form method="POST" action="{{ route('lab.embed') }}" enctype="multipart/form-data" class="mt-6 space-y-5 rounded-[1.75rem] border border-slate-200 bg-white p-5 shadow-sm sm:p-6 dark:border-slate-800 dark:bg-slate-900/70 dark:shadow-none">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="lab-profile" class="text-sm font-semibold">Profil</label>
                <div class="mt-1.5">
                    <x-select-dropdown name="profile" id="lab-profile">
                        @foreach ($catalog as $key => $profile)<option value="{{ $key }}">{{ $profile['label'] }}</option>@endforeach
                    </x-select-dropdown>
                </div>
            </div>
            <div>
                <label for="lab-algorithm" class="text-sm font-semibold">Algoritma</label>
                <div class="mt-1.5">
                    <x-select-dropdown name="algorithm" id="lab-algorithm"></x-select-dropdown>
                </div>
                <p id="lab-algo-desc" class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300"></p>
            </div>
        </div>
        <div>
            <label for="lab-cover" class="text-sm font-semibold">Cover PNG</label>
            <input id="lab-cover" type="file" name="cover" accept=".png,image/png" required class="mt-1.5 w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
        </div>
        <div>
            <label for="lab-message" class="text-sm font-semibold">Pesan</label>
            <textarea id="lab-message" name="message" rows="2" required class="mt-1.5 w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">Pesan lab rahasia</textarea>
        </div>
        <div>
            <div class="flex items-center gap-2">
                <label for="lab-secret" class="text-sm font-semibold">Passphrase / Kunci</label>
                <button type="button" id="lab-copy-btn" aria-label="Salin kunci atau passphrase" class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-800 shadow-sm transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:shadow-none dark:hover:bg-slate-700/70" disabled>
                    <x-icon name="copy" class="h-4 w-4 shrink-0 lab-copy-icon-copy" />
                    <x-icon name="check" class="hidden h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400 lab-copy-icon-check" />
                    <span id="lab-copy-label">Salin Kunci</span>
                </button>
            </div>
            <input id="lab-secret" type="text" name="secret" value="lab-passphrase-demo" required class="mt-1.5 w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2.5 font-mono text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        </div>
        <button class="inline-flex items-center gap-2 rounded-full bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500"><x-icon name="beaker" class="h-4 w-4 shrink-0" /> Embed ke Lab</button>
    </form>

    @if(!empty($lab))
        <div class="mt-6 grid gap-4 sm:grid-cols-3">
            <figure class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900/70 dark:shadow-none">
                <figcaption class="mb-2 flex items-center justify-between">
                    <span class="text-sm font-semibold">Cover</span>
                    <span class="font-mono text-[11px] text-slate-500 dark:text-slate-400">PNG asli</span>
                </figcaption>
                <img src="{{ route('lab.preview', 'cover') }}" class="w-full rounded-2xl" alt="Cover">
                <p class="mt-2.5 text-xs text-slate-500 dark:text-slate-400">Citra asli sebelum penyisipan LSB.</p>
            </figure>
            <figure class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900/70 dark:shadow-none">
                <figcaption class="mb-2 flex items-center justify-between gap-2">
                    <span class="text-sm font-semibold">Stego</span>
                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 font-mono text-[11px] text-emerald-900 dark:bg-emerald-950 dark:text-emerald-300">{{ $lab['profile'] }} / {{ $lab['algorithm'] }}</span>
                </figcaption>
                <img src="{{ route('lab.preview', 'stego') }}" class="w-full rounded-2xl" alt="Stego">
                <div class="mt-2.5 space-y-1 font-mono text-xs text-slate-500 dark:text-slate-400">
                    <p>MSE: {{ number_format($lab['metrics']['mse'] ?? 0, 6) }}</p>
                    <p>PSNR: {{ isset($lab['metrics']['psnr_db']) && $lab['metrics']['psnr_db'] !== null ? number_format($lab['metrics']['psnr_db'], 2).' dB' : '∞ dB' }} <span class="font-sans">(∞ dB jika MSE=0)</span></p>
                </div>
            </figure>
            <figure class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900/70 dark:shadow-none">
                <figcaption class="mb-2 flex items-center justify-between gap-2">
                    <span class="text-sm font-semibold">Stego + Ubah 1 Piksel</span>
                    <span class="rounded-full bg-slate-200/80 px-2 py-0.5 text-[11px] text-slate-600 dark:bg-slate-800 dark:text-slate-400">Menunggu aksi</span>
                </figcaption>
                <img src="{{ route('lab.preview', 'tampered') }}" class="w-full rounded-2xl" alt="Tampered" onerror="this.classList.add('opacity-40')">
                <p class="mt-2.5 text-xs text-slate-500 dark:text-slate-400">1 piksel diubah setelah tombol ditekan.</p>
            </figure>
        </div>

        <form method="POST" action="{{ route('lab.tamper') }}" class="mt-5">
            @csrf
            <button class="inline-flex items-center gap-2 rounded-full bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-500">
                <x-icon name="crosshair" class="h-4 w-4 shrink-0" /> Ubah 1 Piksel &amp; Coba Extract
            </button>
        </form>

        @if(!empty($tamperResult))
            <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1 rounded-[1.75rem] border px-5 py-4 text-sm {{ str_starts_with($tamperResult['result'], 'DITOLAK') ? 'border-rose-300 bg-rose-100 text-rose-900 dark:border-rose-800 dark:bg-rose-950 dark:text-rose-200' : 'border-amber-300 bg-amber-100 text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200' }}">
                <x-icon :name="str_starts_with($tamperResult['result'], 'DITOLAK') ? 'x-circle' : 'alert-triangle'" class="h-5 w-5 shrink-0" />
                <p class="min-w-0 flex-1 font-medium leading-relaxed"><strong>Hasil uji:</strong> {{ $tamperResult['result'] }}</p>
                <span class="font-mono text-xs opacity-80">{{ $tamperResult['time'] }}</span>
            </div>
        @endif
    @endif
</div>

<script>
@php $catalogJs = collect($catalog)->map(fn ($p) => ['algorithms' => collect($p['algorithms'])->map(fn ($a) => ['label' => $a['label'], 'description' => $a['description']])->all()])->all(); @endphp
const __catalog = @json($catalogJs);
const profileSel = document.getElementById('lab-profile'), algoSel = document.getElementById('lab-algorithm'), descEl = document.getElementById('lab-algo-desc');
function updateDesc() {
    descEl.textContent = __catalog[profileSel.value]?.algorithms[algoSel.value]?.description ?? '';
}
function fillAlgos() {
    const prof = __catalog[profileSel.value];
    algoSel.innerHTML = Object.keys(prof.algorithms).map(k => `<option value="${k}">${prof.algorithms[k].label}</option>`).join('');
    updateDesc();
}
profileSel.addEventListener('change', fillAlgos);
algoSel.addEventListener('change', updateDesc);
fillAlgos();

// Salin Kunci (Lab): copies the passphrase field locally, never sends it anywhere extra.
(() => {
    const btn = document.getElementById('lab-copy-btn');
    const input = document.getElementById('lab-secret');
    const label = document.getElementById('lab-copy-label');
    const iconCopy = btn.querySelector('.lab-copy-icon-copy');
    const iconCheck = btn.querySelector('.lab-copy-icon-check');
    let copiedTimer = null;
    const syncDisabled = () => { btn.disabled = !input.value; };
    input.addEventListener('input', syncDisabled);
    syncDisabled();
    btn.addEventListener('click', async () => {
        if (!input.value || btn.disabled) return;
        try {
            try {
                await navigator.clipboard.writeText(input.value);
            } catch (e) {
                const ta = document.createElement('textarea');
                ta.value = input.value;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                ta.remove();
            }
            label.textContent = 'Tersalin';
            iconCopy.classList.add('hidden');
            iconCheck.classList.remove('hidden');
            clearTimeout(copiedTimer);
            copiedTimer = setTimeout(() => {
                label.textContent = 'Salin Kunci';
                iconCopy.classList.remove('hidden');
                iconCheck.classList.add('hidden');
            }, 2000);
        } catch (e) { /* clipboard unavailable: leave label unchanged */ }
    });
})();
</script>
@endsection
