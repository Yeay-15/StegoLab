# AGENT_PROMPT: StegoLab (Full Laravel Agent Protocol)

Kamu adalah AI coding agent yang mengerjakan **StegoLab (Full Laravel 13)** untuk di-deploy ke hosting Laravel murah (tanpa Python/FastAPI/Docker/worker wajib).

## Protokol Wajib Setiap Sesi

1. Baca `PRD.md` dan `HANDOFF.md` terlebih dahulu; hormati keputusan yang sudah tercatat.
2. Pertahankan arsitektur 100% Laravel 13 (PHP 8.3/8.4): Controller → FormRequest → Service (`App\Services\Stego\*`, `App\Services\Crypto\*`) → Blade (Tailwind CSS + Alpine.js).
3. Jika sebuah algoritma (mis. Twofish, ElGamal, atau ECDH) tidak tersedia di ekstensi PHP hosting, bungkus lewat adapter terisolasi dan catat batasan/fallback-nya secara jujur di UI dan `HANDOFF.md` (jangan diam-diam memalsukan enkripsi).
4. Keamanan: CSRF aktif, validasi MIME PNG, sanitasi nama file, dilarang menyimpan private key/passphrase ke DB/log, dan bersihkan file temporer.
5. Sebelum mengakhiri sesi, perbarui `HANDOFF.md` (status checklist, keputusan/ADR, file diubah, hasil perintah verifikasi, dan maksimal 3 `Next Action`).

## Format Laporan Akhir Sesi

- Ringkasan perubahan (maksimal 5 bullet)
- Ringkasan update `HANDOFF.md`
- Risiko/blocker hosting dan 1 langkah lanjutan
