# Product Requirements Document (PRD): StegoLab

**Full Laravel 13 — Single Deployment**

| Atribut | Keterangan |
| :--- | :--- |
| Nama Aplikasi | StegoLab |
| Versi | 1.1 (Full Laravel Edition — UAS Kriptografi & Steganografi) |
| Target Rilis | 28 Desember 2026 |
| Stack Utama | Laravel 13, PHP 8.3/8.4, Blade, Tailwind CSS, Alpine.js, SQLite/MySQL/MariaDB |
| Engine Stego & Kripto | 100% PHP di dalam Laravel (`App\Services\Stego\...` dan `App\Services\Crypto\...`), tanpa service Python/FastAPI eksternal |
| Target Deployment | Shared hosting / hosting murah khusus Laravel (cPanel/DirectAdmin/Apache/Nginx + PHP-FPM) |

---

## 1. Tujuan & Ruang Lingkup

StegoLab adalah aplikasi web steganografi hibrida berbasis **Laravel 13 penuh** yang menyatukan seluruh **12 sub-materi kriptografi** dari tiga jurnal kelompok ke dalam satu alur *embed* dan *extract* citra PNG (LSB).

Pesan dienkripsi terlebih dahulu sesuai profil jurnal yang dipilih, lalu disisipkan ke piksel `cover.png` menjadi `stego.png` tanpa bergantung pada daemon atau container tambahan.

## 2. Pemetaan 12 Sub-Materi ke Modul PHP

| Profil | Sumber Jurnal | 4 Sub-Materi | Implementasi PHP Target |
| :--- | :--- | :--- | :--- |
| `modern` | Jurnal 1 (SSSST) | AES-256-GCM, ChaCha20-Poly1305, RSA-OAEP, SHA-256 | OpenSSL AEAD (`openssl_encrypt`/`openssl_decrypt`), `openssl_pkey_*` / `phpseclib`, `hash('sha256')` |
| `session` | Jurnal 2 (CipherGuard) | Twofish, Salsa20, Diffie-Hellman (ECDH), ECC (SECP256R1) | Pure PHP fallback/adapter untuk Twofish & Salsa20 + ECDH/ECC (cek dukungan ekstensi hosting; sediakan mode simulasi/fallback terlabel bila ekstensi absen) |
| `edu` | Jurnal 3 (Kriptona) | DES-CBC, RC4, ElGamal, HMAC-SHA-256 | OpenSSL/adapter DES-CBC & RC4, `phpseclib`/GMP/BCMath untuk ElGamal, `hash_hmac` |

## 3. Arsitektur Aplikasi (Single-App Laravel)

```text
Browser (Dosen / Pengguna)
   │ HTTPS
   ▼
Laravel 13 (Public Web Root / Shared Hosting)
 ├── Routes & Controllers
 │    └── EmbedController, ExtractController, LabController, HistoryController
 ├── Services
 │    ├── Stego\LsbPngService         (GD/Imagick bit-level embed/extract + magic header STGL)
 │    ├── Stego\ImageMetricsService   (MSE, PSNR, kapasitas byte, perbandingan ukuran)
 │    └── Crypto\CryptoProfileManager (dispatch 3 profil / 12 metode + capability check)
 └── Storage/DB
      └── SQLite/MariaDB untuk stego_logs; file temp dibersihkan setelah proses
```

## 4. Fitur & Rute Utama

| Rute | Halaman | Fitur |
| :--- | :--- | :--- |
| `/` | Beranda & Checklist 12 Metode | Ringkasan alur, status kompatibilitas PHP/ekstensi hosting, kartu 12 metode (klik untuk prefill `/embed`), ringkasan log |
| `/embed` | Sisipkan Pesan | Upload PNG (maks. 5 MB, disarankan ≤ 1600×1600), input pesan UTF-8/emoji, pilih profil & algoritma, generate kunci sementara atau input manual, unduh `stego.png`, tampilkan PSNR, MSE, kapasitas, dan waktu proses |
| `/extract` | Ekstrak & Verifikasi | Upload `stego.png`, baca header LSB (`STGL`), masukkan kunci/passphrase, tampilkan pesan asli beserta status integritas atau alasan penolakan |
| `/lab` | Perbandingan & Uji Negatif | Tampilan berdampingan `cover.png` vs `stego.png` dan tombol simulasi **Ubah 1 Piksel** untuk membuktikan kegagalan verifikasi integritas |
| `/history` | Riwayat Simulasi | Log operasi dari `stego_logs`, filter profil/status, ekspor CSV, hapus riwayat |

## 5. Format Payload LSB (STGL)

| Urutan | Bagian | Keterangan |
| :--- | :--- | :--- |
| 1 | Magic (4 byte) | `STGL` |
| 2 | Metadata | Versi & profil/algoritma (JSON/binary tervalidasi) |
| 3 | Panjang payload | 4 byte, unsigned big-endian |
| 4 | Payload terenkripsi | Ciphertext + nonce/IV + tag/hash/wrapped key sesuai profil |

Ekstraksi gagal dengan pesan yang jelas jika magic tidak cocok, panjang payload melebihi kapasitas, atau verifikasi integritas gagal.

## 6. Skema Database (`stego_logs`)

| Kolom | Keterangan |
| :--- | :--- |
| `id` | Primary key |
| `operation` | `embed` / `extract` |
| `profile` | `modern` / `session` / `edu` |
| `algorithm` | Algoritma yang dipakai |
| `payload_bytes` | Ukuran payload |
| `cover_size_bytes` | Ukuran citra cover (nullable) |
| `stego_size_bytes` | Ukuran citra stego |
| `psnr_db` | Nilai PSNR (nullable) |
| `process_time_ms` | Waktu proses |
| `status` | `success` / `verified` / `rejected` |
| `created_at` | Waktu pencatatan |

## 7. Keamanan & Batasan Hosting Murah

- **Stateless secrets:** private key, shared secret, dan passphrase tidak pernah disimpan permanen di database atau folder publik.
- **Validasi web:** CSRF aktif, sanitasi nama file, cek MIME `image/png` aktual (bukan cuma ekstensi), dan batas ukuran unggahan.
- **Shared-hosting readiness:** kompatibel dengan DocumentRoot yang diarahkan ke `public/` (atau rewrite `.htaccess` yang aman), tanpa worker queue wajib, ada pembersihan file sementara, serta pengecekan `extension_loaded('gd')` dan `openssl`.
