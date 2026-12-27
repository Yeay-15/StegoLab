@extends('layouts.app')
@section('content')
<div class="mx-auto max-w-3xl">
    <h1 class="flex items-center gap-2.5 text-2xl font-bold tracking-tight"><x-icon name="arrow-up-tray" class="h-6 w-6 shrink-0 text-indigo-600 dark:text-indigo-400" /> Sisipkan Pesan (Embed)</h1>
    <p class="mt-1.5 text-sm leading-relaxed text-slate-600 dark:text-slate-400">Upload PNG maks 5 MB (disarankan ≤1600×1600). Pesan bisa berisi emoji/UTF-8. Unduh <code class="rounded-md bg-slate-200/80 px-1.5 py-0.5 font-mono text-xs dark:bg-slate-800">stego.png</code>.</p>

    <form method="POST" action="{{ route('embed.store') }}" enctype="multipart/form-data" @submit.prevent="submitEmbed($event)"
          x-data="embedForm()" class="mt-6 space-y-5 rounded-[1.75rem] border border-slate-200 bg-white p-5 shadow-sm sm:p-6 dark:border-slate-800 dark:bg-slate-900/70 dark:shadow-none">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="profile" class="text-sm font-semibold">Profil</label>
                <div class="mt-1.5">
                    <x-select-dropdown name="profile" id="profile" x-model="profile" @change="algorithm = algorithmsFor(profile)[0]?.key">
                        @foreach ($catalog as $key => $profile)
                            <option value="{{ $key }}" {{ $key === $selectedProfile ? 'selected' : '' }}>{{ $profile['label'] }}</option>
                        @endforeach
                    </x-select-dropdown>
                </div>
            </div>
            <div>
                <label for="algorithm" class="text-sm font-semibold">Algoritma</label>
                <div class="mt-1.5">
                    <x-select-dropdown name="algorithm" id="algorithm" x-model="algorithm">
                        <template x-for="a in algorithmsFor(profile)" :key="a.key">
                            <option :value="a.key" x-text="a.label"></option>
                        </template>
                    </x-select-dropdown>
                </div>
            </div>
        </div>

        <div x-show="selectedAlgo?.description" class="rounded-2xl bg-slate-100 px-4 py-3 dark:bg-slate-800/80">
            <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300" x-text="selectedAlgo?.description"></p>
        </div>

        <div>
            <label for="cover" class="text-sm font-semibold">Citra cover PNG</label>
            <input id="cover" type="file" name="cover" accept=".png,image/png" required @change="onCoverChange($event)" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
            <div x-show="coverInfo" x-cloak class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 rounded-xl bg-indigo-50 px-3.5 py-2.5 text-xs text-indigo-950 ring-1 ring-inset ring-indigo-200 dark:bg-indigo-950/60 dark:text-indigo-100 dark:ring-indigo-800">
                <span class="font-semibold" x-text="coverInfo?.name"></span>
                <span x-text="coverInfo?.sizeLabel"></span>
                <span x-show="coverInfo?.dimensions" x-text="coverInfo?.dimensions"></span>
                <span x-show="coverInfo?.capacityLabel" x-text="coverInfo?.capacityLabel"></span>
                <span x-show="coverInfo?.tooLarge" class="font-semibold text-rose-700 dark:text-rose-300">Melebihi 5 MB - server akan menolak.</span>
            </div>
            <p class="mt-1.5 text-xs text-slate-600 dark:text-slate-300">Kapasitas ≈ lebar×tinggi×3/8 byte. MIME aktual diverifikasi server (bukan ekstensi).</p>
        </div>

        <div>
            <label for="message" class="text-sm font-semibold">Pesan rahasia</label>
            <textarea id="message" name="message" rows="4" required maxlength="10000" placeholder="Tulis pesan rahasia (UTF-8/emoji boleh)…" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500"></textarea>
        </div>

        <div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <label for="secret" class="text-sm font-semibold" x-text="secretLabel">Passphrase</label>
                <div class="flex items-center gap-2">
                    <button type="button" @click="copySecret" :disabled="!secret || copying" aria-label="Salin kunci atau passphrase" class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-800 shadow-sm transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:shadow-none dark:hover:bg-slate-700/70">
                        <x-icon name="copy" class="h-4 w-4 shrink-0" x-show="!copied" />
                        <x-icon name="check" class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" x-show="copied" x-cloak />
                        <span x-text="copied ? 'Tersalin' : 'Salin Kunci'"></span>
                    </button>
                    <button type="button" @click="generateKey" :disabled="generating" class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-800 shadow-sm transition hover:bg-slate-50 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:shadow-none dark:hover:bg-slate-700/70">
                        <x-icon name="key-round" class="h-4 w-4 shrink-0" />
                        <span x-text="generating ? 'Membuat…' : 'Generate kunci sementara'"></span>
                    </button>
                </div>
            </div>
            <textarea id="secret" name="secret" x-model="secret" rows="3" required placeholder="Masukkan passphrase…" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2.5 font-mono text-xs text-slate-900 placeholder:text-slate-500 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500"></textarea>
            <div x-show="warning" x-cloak class="mt-2 flex items-center gap-2 rounded-full border border-amber-300 bg-amber-100 px-3.5 py-2 text-xs font-medium text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200">
                <x-icon name="alert-triangle" class="h-4 w-4 shrink-0" />
                <span x-text="warning"></span>
            </div>
            <p class="mt-2 text-xs leading-relaxed text-slate-500 dark:text-slate-400">Untuk RSA/ECDH/ECC/ElGamal, generate menghasilkan private key - pakai private key yang sama (atau public PEM penerima) saat Extract/Embed. Server tidak menyimpan kunci ini.</p>
        </div>

        <div x-show="errorMessage" x-cloak class="flex items-start gap-2 rounded-xl border border-rose-300 bg-rose-100 px-4 py-3 text-sm text-rose-900 dark:border-rose-800 dark:bg-rose-950 dark:text-rose-200">
            <x-icon name="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
            <span x-text="errorMessage"></span>
        </div>

        <button type="submit" :disabled="submitting" class="inline-flex items-center gap-2 rounded-full bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 disabled:cursor-wait disabled:opacity-70">
            <svg x-show="submitting" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z"></path></svg>
            <span x-text="submitting ? 'Memproses embed…' : 'Embed & Unduh stego.png'"></span>
            <span x-show="!submitting"><x-icon name="arrow-down-tray" class="h-4 w-4 shrink-0" /></span>
        </button>
    </form>
</div>

<script>
@php $catalogJs = collect($catalog)->map(fn ($p) => ['algorithms' => collect($p['algorithms'])->map(fn ($a) => ['label' => $a['label'], 'type' => $a['type'], 'description' => $a['description']])->all()])->all(); @endphp
const __catalog = @json($catalogJs);
function embedForm() {
    return {
        profile: @json($selectedProfile),
        algorithm: @json($selectedAlgorithm),
        secret: '',
        generating: false,
        warning: '',
        submitting: false,
        errorMessage: '',
        copying: false,
        copied: false,
        coverInfo: null,
        async copySecret() {
            if (!this.secret || this.copying) return;
            this.copying = true;
            try {
                try {
                    await navigator.clipboard.writeText(this.secret);
                } catch (e) {
                    const ta = document.createElement('textarea');
                    ta.value = this.secret;
                    ta.style.position = 'fixed';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    ta.remove();
                }
                this.copied = true;
                setTimeout(() => { this.copied = false; }, 2000);
            } finally {
                this.copying = false;
            }
        },
        async submitEmbed(event) {
            if (this.submitting) return;
            this.submitting = true;
            this.errorMessage = '';
            try {
                const form = event.target;
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: new FormData(form),
                });
                const contentType = res.headers.get('content-type') || '';
                if (!contentType.includes('image/png')) {
                    let message = 'Embed gagal. Periksa kembali gambar, pesan, dan kunci Anda.';
                    try {
                        const data = await res.json();
                        const flat = data.errors ? Object.values(data.errors).flat() : [];
                        message = data.message || flat.join(' ') || message;
                    } catch (e) { /* non-JSON response: keep generic message, never download it */ }
                    this.errorMessage = message;
                    return;
                }
                const blob = await res.blob();
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = 'stego.png';
                document.body.appendChild(link);
                link.click();
                link.remove();
                setTimeout(() => URL.revokeObjectURL(url), 4000);
            } catch (e) {
                this.errorMessage = 'Tidak dapat menghubungi server. Periksa koneksi lalu coba lagi.';
            } finally {
                this.submitting = false;
            }
        },
        formatSize(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
        },
        onCoverChange(event) {
            const file = event.target.files?.[0];
            if (!file) { this.coverInfo = null; return; }
            const info = { name: file.name, sizeLabel: this.formatSize(file.size), dimensions: '', capacityLabel: '', tooLarge: file.size > 5 * 1024 * 1024 };
            this.coverInfo = info;
            const url = URL.createObjectURL(file);
            const img = new Image();
            img.onload = () => {
                const capacity = Math.floor(img.naturalWidth * img.naturalHeight * 3 / 8);
                this.coverInfo = { ...info, dimensions: img.naturalWidth + '×' + img.naturalHeight + ' px', capacityLabel: 'Kapasitas ±' + capacity.toLocaleString('id-ID') + ' byte' };
                URL.revokeObjectURL(url);
            };
            img.onerror = () => URL.revokeObjectURL(url);
            img.src = url;
        },
        algorithmsFor(profile) {
            const prof = __catalog[profile];
            if (!prof) return [];
            return Object.keys(prof.algorithms).map(key => {
                return { key, label: prof.algorithms[key].label, type: prof.algorithms[key].type, description: prof.algorithms[key].description };
            });
        },
        get selectedAlgo() { return this.algorithmsFor(this.profile).find(a => a.key === this.algorithm); },
        get secretLabel() {
            const t = this.selectedAlgo?.type;
            if (t === 'pem') return 'Private/Public Key (PEM)';
            if (t === 'elgamal') return 'Kunci ElGamal (JSON)';
            return 'Passphrase';
        },
        async generateKey() {
            this.generating = true;
            try {
                const res = await fetch(@json(route('embed.generate-key')), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                    body: JSON.stringify({ profile: this.profile, algorithm: this.algorithm })
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Gagal generate kunci.');
                this.secret = data.secret;
                this.warning = data.warning;
            } catch (e) { this.warning = e.message; }
            finally { this.generating = false; }
        }
    };
}
</script>
@endsection
