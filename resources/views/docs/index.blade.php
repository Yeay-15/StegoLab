@extends('layouts.app')
@section('content')
<div class="mx-auto max-w-4xl space-y-10">
    <section>
        <h1 class="flex items-center gap-2.5 text-2xl font-bold tracking-tight"><x-icon name="book-open" class="h-6 w-6 shrink-0 text-indigo-600 dark:text-indigo-400" /> Panduan StegoLab</h1>
        <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
            StegoLab adalah aplikasi web steganografi yang berjalan <strong>100% di Laravel/PHP</strong> - tanpa layanan terpisah.
            Pesan rahasia dienkripsi dulu dengan salah satu dari <strong>12 metode kriptografi</strong>, lalu ciphertext-nya disisipkan ke piksel citra PNG (LSB) dengan header <code class="rounded-md bg-slate-200/80 px-1.5 py-0.5 font-mono text-xs dark:bg-slate-800">STGL</code> menjadi <code class="rounded-md bg-slate-200/80 px-1.5 py-0.5 font-mono text-xs dark:bg-slate-800">stego.png</code>.
            Ekstraksi membaca header tersebut, memverifikasi integritasnya, lalu menampilkan pesan asli.
        </p>
    </section>

    <section class="space-y-4">
        <h2 class="text-lg font-bold">Langkah Penggunaan</h2>

        <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900/70 dark:shadow-none sm:p-6">
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-sm font-bold text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">1</span>
                <h3 class="font-bold">Embed - <a class="text-indigo-600 hover:underline dark:text-indigo-300" href="{{ route('embed.create') }}">Sisipkan Pesan</a></h3>
            </div>
            <ol class="mt-3 list-decimal space-y-1.5 pl-6 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                <li>Upload citra cover PNG (maks. 5 MB, disarankan ≤1600×1600).</li>
                <li>Pilih profil dan algoritma metode kriptografi yang diinginkan.</li>
                <li>Tekan <strong>Generate kunci sementara</strong> atau isi passphrase/kunci sendiri - simpan nilai ini untuk proses extract.</li>
                <li>Tulis pesan rahasia, lalu klik <strong>Embed &amp; Unduh stego.png</strong>. Nilai PSNR/MSE hasil penyisipan tercatat di halaman History.</li>
            </ol>
        </article>

        <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900/70 dark:shadow-none sm:p-6">
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-sm font-bold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">2</span>
                <h3 class="font-bold">Extract - <a class="text-indigo-600 hover:underline dark:text-indigo-300" href="{{ route('extract.create') }}">Ekstrak &amp; Verifikasi</a></h3>
            </div>
            <ol class="mt-3 list-decimal space-y-1.5 pl-6 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                <li>Upload berkas <code class="rounded bg-slate-200/80 px-1 font-mono text-xs dark:bg-slate-800">stego.png</code> hasil embed.</li>
                <li>Masukkan passphrase/private key yang <strong>sama persis</strong> seperti saat embed.</li>
                <li>Periksa status verifikasi integritas: berhasil menampilkan pesan asli, atau ditolak dengan alasan kegagalan verifikasi.</li>
            </ol>
        </article>

        <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900/70 dark:shadow-none sm:p-6">
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-sm font-bold text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">3</span>
                <h3 class="font-bold">Lab - <a class="text-indigo-600 hover:underline dark:text-indigo-300" href="{{ route('lab.index') }}">Uji Ubah 1 Piksel</a></h3>
            </div>
            <ol class="mt-3 list-decimal space-y-1.5 pl-6 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                <li>Embed cover PNG di sesi lab, lalu bandingkan tampilan cover vs stego beserta metrik MSE/PSNR.</li>
                <li>Klik <strong>Ubah 1 Piksel &amp; Coba Extract</strong>.</li>
                <li>Ekstraksi berikutnya harus <strong>ditolak</strong> - bukti bahwa verifikasi integritas menangkap perubahan sekecil satu piksel.</li>
            </ol>
        </article>

        <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900/70 dark:shadow-none sm:p-6">
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-sm font-bold text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">4</span>
                <h3 class="font-bold">History - <a class="text-indigo-600 hover:underline dark:text-indigo-300" href="{{ route('history.index') }}">Riwayat Simulasi</a></h3>
            </div>
            <ol class="mt-3 list-decimal space-y-1.5 pl-6 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                <li>Lihat log operasi embed/extract, lalu saring berdasarkan profil atau status (success/verified/rejected).</li>
                <li>Klik <strong>Export CSV</strong> untuk mengunduh riwayat (sesuai filter aktif).</li>
                <li>Gunakan <strong>Hapus semua riwayat</strong> untuk membersihkan log bila diperlukan.</li>
            </ol>
        </article>
    </section>

    <section class="space-y-4">
        <h2 class="text-lg font-bold">Format Media &amp; Kompatibilitas</h2>
        <p class="text-sm text-slate-600 dark:text-slate-400">StegoLab hanya mendukung PNG pada alur utama. Alasan teknisnya adalah kompresi format media menentukan apakah bit LSB dan header <code class="rounded-md bg-slate-200/80 px-1.5 py-0.5 font-mono text-xs dark:bg-slate-800">STGL</code> tetap utuh setelah penyisipan.</p>
        <div class="overflow-x-auto rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900/70 dark:shadow-none">
            <table class="w-full min-w-[640px] text-sm">
                <thead class="bg-slate-100 text-left text-xs uppercase tracking-wide text-slate-600 dark:bg-slate-800/80 dark:text-slate-300">
                    <tr><th class="px-4 py-3 font-semibold whitespace-nowrap">Format</th><th class="px-4 py-3 font-semibold whitespace-nowrap">Status</th><th class="px-4 py-3 font-semibold">Alasan teknis</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 font-semibold">PNG</td>
                        <td class="whitespace-nowrap px-4 py-3"><span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-medium text-emerald-900 dark:bg-emerald-950 dark:text-emerald-300"><x-icon name="check" class="h-3 w-3 shrink-0" /> Didukung penuh (utama)</span></td>
                        <td class="px-4 py-3 leading-relaxed text-slate-600 dark:text-slate-300">Kompresi <em>lossless</em> sehingga bit LSB dan header <code class="rounded bg-slate-200/80 px-1 font-mono text-xs dark:bg-slate-800">STGL</code> tetap utuh, serta mendukung metrik PSNR/MSE dan uji 1 piksel di Lab.</td>
                    </tr>
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 font-semibold">BMP</td>
                        <td class="whitespace-nowrap px-4 py-3"><span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300">Di luar alur utama</span></td>
                        <td class="px-4 py-3 leading-relaxed text-slate-600 dark:text-slate-300">Secara teknis <em>lossless</em> dan menggunakan data piksel mentah yang dekat dengan LSB, tetapi tidak terkompresi sehingga ukuran berkas jauh lebih besar dibandingkan PNG.</td>
                    </tr>
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 font-semibold">WebP</td>
                        <td class="whitespace-nowrap px-4 py-3"><span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-medium text-amber-900 dark:bg-amber-950 dark:text-amber-300">Bersyarat</span></td>
                        <td class="px-4 py-3 leading-relaxed text-slate-600 dark:text-slate-300">Hanya aman pada mode <em>lossless</em>; re-encode ke mode <em>lossy</em> dapat mengubah nilai piksel dan merusak bit LSB.</td>
                    </tr>
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 font-semibold">JPEG</td>
                        <td class="whitespace-nowrap px-4 py-3"><span class="inline-flex items-center gap-1 rounded-full bg-rose-100 px-2.5 py-1 text-[11px] font-medium text-rose-900 dark:bg-rose-950 dark:text-rose-300">Tidak didukung</span></td>
                        <td class="px-4 py-3 leading-relaxed text-slate-600 dark:text-slate-300">Berbasis kompresi <em>lossy</em> (DCT), sehingga penyisipan LSB standar mudah rusak saat kuantisasi dan memicu kegagalan verifikasi integritas.</td>
                    </tr>
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 font-semibold">WAV</td>
                        <td class="whitespace-nowrap px-4 py-3"><span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300">Di luar alur utama</span></td>
                        <td class="px-4 py-3 leading-relaxed text-slate-600 dark:text-slate-300">PCM <em>uncompressed</em> adalah padanan <em>lossless</em> terdekat untuk LSB audio, tetapi membutuhkan struktur header audio dan berbeda dari alur <code class="rounded bg-slate-200/80 px-1 font-mono text-xs dark:bg-slate-800">STGL</code> citra.</td>
                    </tr>
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 font-semibold">MP3</td>
                        <td class="whitespace-nowrap px-4 py-3"><span class="inline-flex items-center gap-1 rounded-full bg-rose-100 px-2.5 py-1 text-[11px] font-medium text-rose-900 dark:bg-rose-950 dark:text-rose-300">Tidak didukung</span></td>
                        <td class="px-4 py-3 leading-relaxed text-slate-600 dark:text-slate-300">Kompresi <em>lossy</em> (psikoakustik) membuang/mengubah detail bit sehingga payload LSB sangat rawan rusak.</td>
                    </tr>
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 font-semibold">Teks</td>
                        <td class="whitespace-nowrap px-4 py-3"><span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300">Di luar alur utama</span></td>
                        <td class="px-4 py-3 leading-relaxed text-slate-600 dark:text-slate-300">Dapat memakai teknik whitespace/zero-width atau appending, tetapi rapuh terhadap normalisasi spasi dan karakter oleh editor atau platform pengiriman teks.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="space-y-4">
        <h2 class="text-lg font-bold">Referensi Jurnal &amp; Materi</h2>
        <p class="text-sm text-slate-600 dark:text-slate-400">12 metode StegoLab diringkas dalam tiga referensi jurnal berikut. Detail dan arsip PDF-nya tersedia di halaman Kelompok:</p>
        <div class="grid gap-4 md:grid-cols-3">
            @foreach ($journals as $journal)
                <article class="group flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-indigo-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900/70 dark:shadow-none dark:hover:border-indigo-700">
                    <span class="flex items-center gap-2">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300"><x-icon name="document-text" class="h-5 w-5 shrink-0" /></span>
                        <span class="text-xs font-semibold uppercase tracking-wide text-indigo-600 dark:text-indigo-300">{{ str_replace('jurnal-', 'Jurnal ', $journal['slug']) }}</span>
                    </span>
                    <h3 class="mt-3 text-sm font-semibold leading-snug group-hover:text-indigo-600 dark:group-hover:text-indigo-300">{{ $journal['title'] }}</h3>
                    <span class="mt-3 flex flex-wrap gap-1.5">
                        @foreach ($journal['methods'] as $method)
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[11px] text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ $method }}</span>
                        @endforeach
                    </span>
                    <span class="mt-auto block pt-4">
                        <a href="{{ route('kelompok') }}#{{ $journal['slug'] }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-indigo-600 transition hover:text-indigo-500 dark:text-indigo-300 dark:hover:text-indigo-200">Buka di Kelompok <x-icon name="arrow-right" class="h-4 w-4 shrink-0" /></a>
                    </span>
                </article>
            @endforeach
        </div>
    </section>

    <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900/70 dark:shadow-none sm:p-6">
        <h2 class="font-bold">Keamanan</h2>
        <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
            <li><strong class="text-slate-900 dark:text-slate-100">Stateless secrets:</strong> passphrase dan private key tidak pernah disimpan ke database maupun log - kunci hanya dipakai sekali pada proses embed/extract.</li>
            <li><strong class="text-slate-900 dark:text-slate-100">Pembersihan file sementara:</strong> berkas stego hasil proses dihapus setelah selesai diunduh/dipakai.</li>
            <li><strong class="text-slate-900 dark:text-slate-100">Validasi MIME PNG aktual:</strong> server memeriksa tipe MIME berkas yang diunggah (bukan sekadar ekstensi) dan membatasi ukurannya, di samping proteksi CSRF.</li>
        </ul>
    </section>
</div>
@endsection
