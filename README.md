<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="public/brand/logo-dark.svg">
    <img src="public/brand/logo-light.svg" alt="StegoLab" width="260">
  </picture>
</p>

<h1 align="center">StegoLab</h1>

<p align="center">
  Aplikasi web steganografi hibrida yang menyatukan 12 metode kriptografi ke dalam satu alur embed dan extract citra PNG (LSB) dengan header <code>STGL</code>, dibangun 100% dengan Laravel dan PHP untuk kebutuhan UAS Kriptografi &amp; Steganografi.
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/PHP-8.3%20%7C%208.4-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.3/8.4">
  <img src="https://img.shields.io/badge/Tailwind%20CSS-4-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white" alt="Tailwind CSS 4">
  <img src="https://img.shields.io/badge/Alpine.js-3-8BC0D0?style=for-the-badge&logo=alpine.js&logoColor=white" alt="Alpine.js">
  <img src="https://img.shields.io/badge/OpenSSL-EAEAEA?style=for-the-badge&logo=openssl&logoColor=black" alt="OpenSSL">
  <img src="https://img.shields.io/badge/PNG_LSB-STGL-4F46E5?style=for-the-badge" alt="PNG LSB STGL">
</p>

---

## Daftar Isi

- [Fitur Utama](#fitur-utama)
- [12 Metode Kriptografi](#12-metode-kriptografi)
- [Format Media &amp; Kompatibilitas](#format-media--kompatibilitas)
- [Arsitektur &amp; Keamanan](#arsitektur--keamanan)
- [Instalasi &amp; Menjalankan Lokal](#instalasi--menjalankan-lokal)
- [Tim Pengembang](#tim-pengembang)

## Fitur Utama

| Route | Halaman | Deskripsi |
| --- | --- | --- |
| `/` | Beranda | Ringkasan alur aplikasi dan kartu 12 metode kriptografi yang dapat diklik untuk langsung mengisi halaman Embed. |
| `/embed` | Embed | Unggah PNG, pilih profil dan algoritma, generate atau isi kunci, lalu unduh `stego.png`. PSNR/MSE hasil penyisipan tercatat di riwayat. |
| `/extract` | Extract | Unggah `stego.png`, masukkan kunci atau passphrase yang sama, lalu terima pesan asli beserta status verifikasi integritas. |
| `/lab` | Lab | Tampilan cover vs stego berdampingan, metrik MSE/PSNR, dan uji negatif ubah 1 piksel untuk membuktikan penolakan integritas. |
| `/history` | History | Log operasi embed/extract dengan filter profil dan status, ekspor CSV, serta hapus riwayat. |
| `/docs` | Panduan | Penjelasan aplikasi, panduan langkah demi langkah, format media &amp; kompatibilitas, referensi jurnal, dan catatan keamanan. |
| `/kelompok` | Kelompok | Identitas tim dan arsip tiga jurnal beserta unduhan PDF-nya. |

## 12 Metode Kriptografi

Metode dikelompokkan ke dalam tiga profil, masing-masing berisi empat metode. Pesan selalu dienkripsi terlebih dahulu sesuai metode terpilih, kemudian ciphertext disisipkan ke piksel PNG.

### Modern

| Metode | Fungsi |
| --- | --- |
| AES-256-GCM | Enkripsi blok modern dengan autentikasi integritas pesan. |
| ChaCha20-Poly1305 | Stream cipher modern dengan autentikasi pesan. |
| RSA-OAEP | Pembungkusan kunci sesi berbasis kriptografi kunci publik. |
| SHA-256 | Sidik jari hash untuk mendeteksi perubahan data. |

### Sesi & Kurva Eliptik

| Metode | Fungsi |
| --- | --- |
| Twofish-CBC | Block cipher 128-bit berbasis jaringan Feistel. |
| Salsa20 | Stream cipher berbasis operasi ARX untuk sesi cepat. |
| ECDH | Kesepakatan kunci bersama antar pihak di atas kurva eliptik. |
| ECC SECP256R1 | Enkripsi berbasis kurva eliptik untuk pertukaran kunci ringkas. |

### Klasik & Edukasi

| Metode | Fungsi |
| --- | --- |
| DES-CBC | Block cipher klasik untuk simulasi dan pembelajaran. |
| RC4 | Stream cipher klasik untuk simulasi aliran bit. |
| ElGamal | Skema enkripsi kunci publik berbasis logaritma diskrit. |
| HMAC-SHA-256 | Kode autentikasi pesan untuk memverifikasi keaslian data. |

## Format Media & Kompatibilitas

StegoLab hanya mendukung PNG pada alur utama karena kompresi format media menentukan apakah bit LSB dan header `STGL` tetap utuh.

| Format | Status | Alasan teknis |
| --- | --- | --- |
| PNG | Didukung penuh (utama) | Kompresi lossless sehingga bit LSB dan header STGL tetap utuh, serta mendukung metrik PSNR/MSE dan uji 1 piksel di Lab. |
| BMP | Di luar alur utama | Secara teknis lossless dan menggunakan data piksel mentah yang dekat dengan LSB, tetapi tidak terkompresi sehingga ukuran berkas jauh lebih besar dibandingkan PNG. |
| WebP | Bersyarat | Hanya aman pada mode lossless; re-encode ke mode lossy dapat mengubah nilai piksel dan merusak bit LSB. |
| JPEG | Tidak didukung | Berbasis kompresi lossy (DCT), sehingga penyisipan LSB standar mudah rusak saat kuantisasi dan memicu kegagalan verifikasi integritas. |
| WAV | Di luar alur utama | PCM uncompressed adalah padanan lossless terdekat untuk LSB audio, tetapi membutuhkan struktur header audio dan berbeda dari alur STGL citra. |
| MP3 | Tidak didukung | Kompresi lossy (psikoakustik) membuang/mengubah detail bit sehingga payload LSB sangat rawan rusak. |
| Teks | Di luar alur utama | Dapat memakai teknik whitespace/zero-width atau appending, tetapi rapuh terhadap normalisasi spasi dan karakter oleh editor atau platform pengiriman teks. |

## Arsitektur & Keamanan

StegoLab adalah aplikasi Laravel 13 *single deployment*: seluruh proses steganografi dan kriptografi berjalan sebagai service PHP di dalam aplikasi (`App\Services\Stego\*` dan `App\Services\Crypto\*`), sehingga siap berjalan di shared hosting Laravel murah tanpa Python, FastAPI, Docker, atau worker wajib.

**Alur aplikasi:**

1. Browser mengunggah PNG dan pesan pada halaman Embed.
2. Controller memvalidasi berkas melalui FormRequest, lalu mendelegasikan enkripsi ke `CryptoProfileManager`.
3. Ciphertext disisipkan ke bit LSB piksel oleh `LsbPngService` dengan format payload di bawah ini.
4. `stego.png` diunduh pengguna, berkas temporer dibersihkan, dan hanya metadata operasi (tanpa isi pesan atau kunci) yang dicatat ke tabel `stego_logs`.

**Format payload LSB (`STGL`):**

| Urutan | Bagian | Keterangan |
| --- | --- | --- |
| 1 | Magic (4 byte) | `STGL` |
| 2 | Metadata | Versi format, profil, dan algoritma |
| 3 | Panjang payload | 4 byte, unsigned big-endian |
| 4 | Payload terenkripsi | Ciphertext beserta nonce/IV/tag sesuai metode |

Ekstraksi gagal dengan pesan yang jelas jika magic tidak cocok, payload terpotong, atau verifikasi integritas gagal.

**Prinsip keamanan:**

- *Stateless secrets*: passphrase dan private key tidak pernah disimpan ke database, log, atau folder publik.
- Validasi web aktif: proteksi CSRF, sanitasi nama file, pemeriksaan MIME PNG aktual (bukan sekadar ekstensi), dan batas ukuran unggahan 5 MB.
- Berkas temporer stego dibersihkan setelah proses selesai.
- Siap shared hosting: DocumentRoot diarahkan ke `public/`, tanpa antrean atau daemon tambahan.

## Instalasi & Menjalankan Lokal

**Prasyarat:** PHP 8.3 atau 8.4 dengan ekstensi `gd`, `openssl`, dan `bcmath`, Composer, serta Node.js untuk build aset.

```bash
# 1. Clone repository lalu masuk ke folder proyek
git clone <url-repository> stegolab
cd stegolab

# 2. Install dependensi PHP dan JavaScript
composer install
npm install

# 3. Siapkan environment, application key, dan database SQLite lokal
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate

# 4. Build aset frontend (Tailwind CSS + Alpine.js)
npm run build

# 5. Jalankan server pengembangan
php artisan serve
```

Lalu buka `http://localhost:8000` di browser.

**PDF jurnal (halaman Kelompok):** letakkan ketiga berkas berikut di `storage/app/journals/` agar dapat diunduh dari halaman `/kelompok`:

```text
storage/app/journals/
  jurnal-1-sssst.pdf
  jurnal-2-cipherguard.pdf
  jurnal-3-kriptona.pdf
```

Bila salah satu berkas belum ada, kartu jurnal terkait akan menampilkan tombol unduh dalam keadaan nonaktif.

**Pengujian:**

```bash
php artisan test
```

## Tim Pengembang

**Kelompok 5 - Kriptografi dan Steganografi, Kelas A1, Teknik Informatika, Universitas Malikussaleh**

| Nama | NIM |
| --- | --- |
| Alam Fahlevi Pranata | 240170076 |
| Gilang Akbar Hadikosyah | 240170133 |
| Alif Auriza | 240170176 |
| Ale Akbar Putra Saragih | 240170005 |
| Cut Tarina | 240170149 |

---

<p align="center">StegoLab - UAS Kriptografi &amp; Steganografi, Universitas Malikussaleh.</p>
