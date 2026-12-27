<?php

namespace App\Services\Crypto;

use phpseclib4\Crypt\DES;
use phpseclib4\Crypt\RC4;
use phpseclib4\Crypt\Salsa20;
use phpseclib4\Crypt\Twofish;
use RuntimeException;

/**
 * Dispatches the 12 sub-materials across 3 profiles (PRD section 2).
 *
 * Availability is checked honestly per algorithm: OpenSSL is preferred,
 * phpseclib4 (pure PHP) is the isolated adapter for ciphers missing from
 * typical hosting OpenSSL builds (Twofish, DES, RC4, Salsa20), BCMath backs
 * textbook ElGamal, and OpenSSL EC backs ECDH / ECC-SECP256R1. Nothing is
 * silently faked - {@see capabilities()} surfaces the active backend.
 *
 * Secrets are stateless: callers pass key material in and get ciphertext
 * fields out; nothing here persists keys.
 */
class CryptoProfileManager
{
    /**
     * @return array<string,array{label:string,description:string,algorithms:array<string,array{label:string,type:string,note:string}>}>
     */
    public function catalog(): array
    {
        return [
            'modern' => [
                'label' => 'Modern',
                'description' => 'Algoritma modern dengan autentikasi pesan.',
                'algorithms' => [
                    'aes-256-gcm' => ['description' => 'Enkripsi blok modern dengan autentikasi integritas pesan.', 'label' => 'AES-256-GCM', 'type' => 'passphrase', 'note' => 'OpenSSL AEAD; kunci diturunkan SHA-256(passphrase).'],
                    'chacha20-poly1305' => ['description' => 'Stream cipher modern dengan autentikasi pesan.', 'label' => 'ChaCha20-Poly1305', 'type' => 'passphrase', 'note' => 'OpenSSL AEAD bila tersedia di hosting.'],
                    'rsa-oaep' => ['description' => 'Pembungkusan kunci sesi berbasis kriptografi kunci publik.', 'label' => 'RSA-OAEP', 'type' => 'pem', 'note' => 'Kunci AES dibungkus RSA-OAEP 2048-bit; pesan via AES-GCM.'],
                    'sha256' => ['description' => 'Sidik jari hash untuk mendeteksi perubahan data.', 'label' => 'SHA-256', 'type' => 'passphrase', 'note' => 'Payload AES-256-GCM; SHA-256(plaintext) diverifikasi saat ekstrak.'],
                ],
            ],
            'session' => [
                'label' => 'Sesi & Kurva Eliptik',
                'description' => 'Algoritma sesi dan kurva eliptik.',
                'algorithms' => [
                    'twofish' => ['description' => 'Block cipher 128-bit berbasis jaringan Feistel.', 'label' => 'Twofish-CBC', 'type' => 'passphrase', 'note' => 'Adapter pure-PHP phpseclib bila OpenSSL hosting tidak menyediakan Twofish.'],
                    'salsa20' => ['description' => 'Stream cipher berbasis operasi ARX untuk sesi cepat.', 'label' => 'Salsa20', 'type' => 'passphrase', 'note' => 'Adapter pure-PHP phpseclib (nonce 8 byte).'],
                    'ecdh' => ['description' => 'Kesepakatan kunci bersama antar pihak di atas kurva eliptik.', 'label' => 'ECDH', 'type' => 'pem', 'note' => 'openssl_pkey_derive; butuh private key EC saat ekstrak.'],
                    'ecc-secp256r1' => ['description' => 'Enkripsi berbasis kurva eliptik untuk pertukaran kunci ringkas.', 'label' => 'ECC SECP256R1', 'type' => 'pem', 'note' => 'Ephemeral EC SECP256R1 + AES-GCM; butuh private key saat ekstrak.'],
                ],
            ],
            'edu' => [
                'label' => 'Klasik & Edukasi',
                'description' => 'Algoritma klasik untuk pembelajaran.',
                'algorithms' => [
                    'des-cbc' => ['description' => 'Block cipher klasik untuk simulasi dan pembelajaran.', 'label' => 'DES-CBC', 'type' => 'passphrase', 'note' => 'Legacy OpenSSL / phpseclib; hanya untuk edukasi.'],
                    'rc4' => ['description' => 'Stream cipher klasik untuk simulasi aliran bit.', 'label' => 'RC4', 'type' => 'passphrase', 'note' => 'Legacy; phpseclib pure-PHP. Jangan dipakai produksi.'],
                    'elgamal' => ['description' => 'Skema enkripsi kunci publik berbasis logaritma diskrit.', 'label' => 'ElGamal', 'type' => 'elgamal', 'note' => 'Teksbook ElGamal dengan BCMath/GMP; pesan panjang = payload besar.'],
                    'hmac-sha256' => ['description' => 'Kode autentikasi pesan untuk memverifikasi keaslian data.', 'label' => 'HMAC-SHA-256', 'type' => 'passphrase', 'note' => 'Enkripsi AES-256-GCM; HMAC-SHA-256 menautkan & memverifikasi ciphertext.'],
                ],
            ],
        ];
    }

    /** @return array<string,array{available:bool,backend:string}> keyed "profile/algorithm" */
    public function capabilities(): array
    {
        $caps = [];
        $opensslCiphers = extension_loaded('openssl') ? openssl_get_cipher_methods(true) : [];
        $has = fn (string $c): bool => in_array($c, $opensslCiphers, true);
        $phpseclib = class_exists(Twofish::class);
        $ecdh = extension_loaded('openssl') && function_exists('openssl_pkey_derive')
            && in_array('prime256v1', openssl_get_curve_names() ?: [], true);

        $caps['modern/aes-256-gcm'] = ['available' => $has('aes-256-gcm'), 'backend' => $has('aes-256-gcm') ? 'OpenSSL' : 'tidak tersedia'];
        $caps['modern/chacha20-poly1305'] = ['available' => $has('chacha20-poly1305'), 'backend' => $has('chacha20-poly1305') ? 'OpenSSL' : 'tidak tersedia di build OpenSSL hosting ini'];
        $caps['modern/rsa-oaep'] = ['available' => extension_loaded('openssl'), 'backend' => extension_loaded('openssl') ? 'OpenSSL (2048-bit)' : 'tidak tersedia'];
        $caps['modern/sha256'] = ['available' => $has('aes-256-gcm'), 'backend' => $has('aes-256-gcm') ? 'OpenSSL AES-GCM + hash(sha256)' : 'tidak tersedia'];
        $caps['session/twofish'] = ['available' => $phpseclib, 'backend' => $has('twofish-cbc') ? 'OpenSSL' : ($phpseclib ? 'phpseclib pure-PHP' : 'tidak tersedia')];
        $caps['session/salsa20'] = ['available' => $phpseclib, 'backend' => $phpseclib ? 'phpseclib pure-PHP' : 'tidak tersedia'];
        $caps['session/ecdh'] = ['available' => $ecdh, 'backend' => $ecdh ? 'OpenSSL prime256v1' : 'openssl_pkey_derive/prime256v1 tidak tersedia'];
        $caps['session/ecc-secp256r1'] = ['available' => $ecdh, 'backend' => $ecdh ? 'OpenSSL prime256v1 (ECIES-style)' : 'tidak tersedia'];
        $caps['edu/des-cbc'] = ['available' => $has('des-cbc') || $phpseclib, 'backend' => $has('des-cbc') ? 'OpenSSL legacy' : ($phpseclib ? 'phpseclib pure-PHP' : 'tidak tersedia')];
        $caps['edu/rc4'] = ['available' => $has('rc4') || $phpseclib, 'backend' => $has('rc4') ? 'OpenSSL legacy' : ($phpseclib ? 'phpseclib pure-PHP' : 'tidak tersedia')];
        $caps['edu/elgamal'] = ['available' => extension_loaded('bcmath') || extension_loaded('gmp'), 'backend' => extension_loaded('bcmath') ? 'BCMath' : (extension_loaded('gmp') ? 'GMP' : 'tidak tersedia')];
        $caps['edu/hmac-sha256'] = ['available' => $has('aes-256-gcm'), 'backend' => $has('aes-256-gcm') ? 'OpenSSL AES-GCM + hash_hmac' : 'tidak tersedia'];

        return $caps;
    }

    public function isValidCombo(string $profile, string $algorithm): bool
    {
        return isset($this->catalog()[$profile]['algorithms'][$algorithm]);
    }

    /**
     * @return array{secret:string,label:string,warning:string}
     */
    public function generateKeyMaterial(string $profile, string $algorithm): array
    {
        $this->assertValid($profile, $algorithm);
        $type = $this->catalog()[$profile]['algorithms'][$algorithm]['type'];

        if ($type === 'pem' && str_starts_with($algorithm, 'rsa')) {
            $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
            if ($key === false || ! openssl_pkey_export($key, $pem)) {
                throw new RuntimeException('Gagal membuat kunci RSA.');
            }

            return ['secret' => $pem, 'label' => 'Private Key RSA (PEM)', 'warning' => 'Simpan private key ini untuk Ekstrak. Jangan dibagikan; tidak disimpan server.'];
        }
        if ($type === 'pem') {
            $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
            if ($key === false || ! openssl_pkey_export($key, $pem)) {
                throw new RuntimeException('Gagal membuat kunci EC.');
            }

            return ['secret' => $pem, 'label' => 'Private Key EC prime256v1 (PEM)', 'warning' => 'Simpan private key ini untuk Ekstrak. Tidak disimpan server.'];
        }
        if ($type === 'elgamal') {
            $secret = $this->elgamalGenerateKeyPair();

            return ['secret' => json_encode($secret), 'label' => 'Kunci ElGamal (JSON p,g,x,y)', 'warning' => 'Simpan JSON ini untuk Ekstrak (x adalah private key). Tidak disimpan server.'];
        }

        return [
            'secret' => base64_encode(random_bytes(24)),
            'label' => 'Passphrase acak',
            'warning' => 'Simpan passphrase ini untuk Ekstrak. Tidak disimpan server.',
        ];
    }

    /**
     * @return array<string,mixed> JSON-able payload fields (no secrets)
     */
    public function encrypt(string $profile, string $algorithm, string $plaintext, string $secret): array
    {
        $this->assertValid($profile, $algorithm);
        if (trim($secret) === '') {
            throw new RuntimeException('Kunci/passphrase wajib diisi.');
        }
        $caps = $this->capabilities()["{$profile}/{$algorithm}"] ?? null;
        if (! ($caps['available'] ?? false)) {
            throw new RuntimeException("Algoritma {$algorithm} tidak tersedia di hosting ini ({$caps['backend']}). Pilih algoritma lain.");
        }

        return match (true) {
            $algorithm === 'aes-256-gcm' => $this->aesGcmEncrypt($plaintext, $this->key32($secret)),
            $algorithm === 'chacha20-poly1305' => $this->chachaEncrypt($plaintext, $this->key32($secret)),
            $algorithm === 'sha256' => ['sha256' => base64_encode(hash('sha256', $plaintext, true))] + $this->aesGcmEncrypt($plaintext, $this->key32($secret)),
            $algorithm === 'hmac-sha256' => $this->hmacEncrypt($plaintext, $secret),
            $algorithm === 'rsa-oaep' => $this->rsaEncrypt($plaintext, $secret),
            $algorithm === 'elgamal' => $this->elgamalEncrypt($plaintext, $secret),
            $algorithm === 'ecdh', $algorithm === 'ecc-secp256r1' => $this->eciesEncrypt($plaintext, $secret, $algorithm),
            $algorithm === 'twofish' => $this->twofishEncrypt($plaintext, $secret),
            $algorithm === 'salsa20' => $this->salsaEncrypt($plaintext, $secret),
            $algorithm === 'des-cbc' => $this->desEncrypt($plaintext, $secret),
            $algorithm === 'rc4' => $this->rc4Encrypt($plaintext, $secret),
            default => throw new RuntimeException('Algoritma tidak dikenal.'),
        };
    }

    /**
     * @param  array<string,mixed>  $payload
     */
    public function decrypt(string $profile, string $algorithm, array $payload, string $secret): string
    {
        $this->assertValid($profile, $algorithm);
        if (trim($secret) === '') {
            throw new RuntimeException('Kunci/passphrase wajib diisi untuk ekstrak.');
        }

        try {
            return match (true) {
                $algorithm === 'aes-256-gcm' => $this->aesGcmDecrypt($payload, $this->key32($secret)),
                $algorithm === 'chacha20-poly1305' => $this->chachaDecrypt($payload, $this->key32($secret)),
                $algorithm === 'sha256' => $this->withSha256Check($payload, fn () => $this->aesGcmDecrypt($payload, $this->key32($secret))),
                $algorithm === 'hmac-sha256' => $this->hmacDecrypt($payload, $secret),
                $algorithm === 'rsa-oaep' => $this->rsaDecrypt($payload, $secret),
                $algorithm === 'elgamal' => $this->elgamalDecrypt($payload, $secret),
                $algorithm === 'ecdh', $algorithm === 'ecc-secp256r1' => $this->eciesDecrypt($payload, $secret),
                $algorithm === 'twofish' => $this->twofishDecrypt($payload, $secret),
                $algorithm === 'salsa20' => $this->salsaDecrypt($payload, $secret),
                $algorithm === 'des-cbc' => $this->desDecrypt($payload, $secret),
                $algorithm === 'rc4' => $this->rc4Decrypt($payload, $secret),
                default => throw new RuntimeException('Algoritma tidak dikenal.'),
            };
        } catch (RuntimeException $e) {
            throw $e;
        } catch (\Throwable) {
            throw new RuntimeException('Dekripsi gagal: kunci/passphrase salah atau payload rusak/rusak 1 piksel (integritas gagal).');
        }
    }

    public function typeOf(string $profile, string $algorithm): string
    {
        $this->assertValid($profile, $algorithm);

        return $this->catalog()[$profile]['algorithms'][$algorithm]['type'];
    }

    private function assertValid(string $profile, string $algorithm): void
    {
        if (! $this->isValidCombo($profile, $algorithm)) {
            throw new RuntimeException('Kombinasi profil/algoritma tidak valid.');
        }
    }

    private function key32(string $secret): string
    {
        return hash('sha256', $secret, true);
    }

    // ---- AEAD helpers -------------------------------------------------

    /** @return array{ct:string,iv:string,tag:string} base64 fields */
    private function aesGcmEncrypt(string $plaintext, string $key): array
    {
        $iv = random_bytes(12);
        $tag = '';
        $ct = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($ct === false) {
            throw new RuntimeException('Enkripsi AES-256-GCM gagal.');
        }

        return ['ct' => base64_encode($ct), 'iv' => base64_encode($iv), 'tag' => base64_encode($tag)];
    }

    /** @param array<string,mixed> $p */
    private function aesGcmDecrypt(array $p, string $key): string
    {
        $pt = openssl_decrypt(base64_decode((string) ($p['ct'] ?? '')), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, base64_decode((string) ($p['iv'] ?? '')), base64_decode((string) ($p['tag'] ?? '')));
        if ($pt === false) {
            throw new RuntimeException('Verifikasi AES-GCM gagal: kunci salah atau payload berubah.');
        }

        return $pt;
    }

    /** @return array{ct:string,iv:string,tag:string} */
    private function chachaEncrypt(string $plaintext, string $key): array
    {
        $iv = random_bytes(12);
        $tag = '';
        $ct = openssl_encrypt($plaintext, 'chacha20-poly1305', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($ct === false) {
            throw new RuntimeException('Enkripsi ChaCha20-Poly1305 gagal (cipher tidak tersedia di OpenSSL hosting).');
        }

        return ['ct' => base64_encode($ct), 'iv' => base64_encode($iv), 'tag' => base64_encode($tag)];
    }

    /** @param array<string,mixed> $p */
    private function chachaDecrypt(array $p, string $key): string
    {
        $pt = openssl_decrypt(base64_decode((string) ($p['ct'] ?? '')), 'chacha20-poly1305', $key, OPENSSL_RAW_DATA, base64_decode((string) ($p['iv'] ?? '')), base64_decode((string) ($p['tag'] ?? '')));
        if ($pt === false) {
            throw new RuntimeException('Verifikasi ChaCha20-Poly1305 gagal.');
        }

        return $pt;
    }

    /** @param callable():string $decrypt */
    private function withSha256Check(array $payload, callable $decrypt): string
    {
        $pt = $decrypt();
        $expected = base64_decode((string) ($payload['sha256'] ?? ''));
        if ($expected === '' || ! hash_equals($expected, hash('sha256', $pt, true))) {
            throw new RuntimeException('Verifikasi integritas SHA-256 gagal.');
        }

        return $pt;
    }

    // ---- HMAC-wrapped AES (edu hmac-sha256) ---------------------------

    /** @return array{ct:string,iv:string,tag:string,hmac:string} */
    private function hmacEncrypt(string $plaintext, string $secret): array
    {
        $fields = $this->aesGcmEncrypt($plaintext, $this->key32($secret));
        $hmacKey = hash('sha256', 'hmac:'.$secret, true);
        $fields['hmac'] = base64_encode(hash_hmac('sha256', base64_decode($fields['ct']).base64_decode($fields['iv']), $hmacKey, true));

        return $fields;
    }

    /** @param array<string,mixed> $p */
    private function hmacDecrypt(array $p, string $secret): string
    {
        $hmacKey = hash('sha256', 'hmac:'.$secret, true);
        $expected = hash_hmac('sha256', base64_decode((string) ($p['ct'] ?? '')).base64_decode((string) ($p['iv'] ?? '')), $hmacKey, true);
        if (! hash_equals(base64_decode((string) ($p['hmac'] ?? '')), $expected)) {
            throw new RuntimeException('Verifikasi HMAC-SHA-256 gagal.');
        }

        return $this->aesGcmDecrypt($p, $this->key32($secret));
    }

    /** @return array{wrapped:string,ct:string,iv:string,tag:string} */
    private function rsaEncrypt(string $plaintext, string $secret): array
    {
        // Secret may be a private PEM (generated) or a public PEM pasted by user.
        $public = null;
        $keyResource = (str_contains($secret, 'BEGIN RSA PRIVATE KEY') || str_contains($secret, 'BEGIN PRIVATE KEY'))
            ? @openssl_pkey_get_private($secret)
            : @openssl_pkey_get_public($secret);
        if ($keyResource !== false) {
            $details = openssl_pkey_get_details($keyResource);
            $public = $details['key'] ?? null;
        }
        if ($public === null) {
            throw new RuntimeException('Kunci RSA tidak valid: tempel PEM public/private key.');
        }
        $aesKey = random_bytes(32);
        if (! openssl_public_encrypt($aesKey, $wrapped, $public, OPENSSL_PKCS1_OAEP_PADDING)) {
            throw new RuntimeException('Enkripsi RSA-OAEP gagal.');
        }
        $fields = $this->aesGcmEncrypt($plaintext, $aesKey);

        return ['wrapped' => base64_encode($wrapped)] + $fields;
    }

    /** @param array<string,mixed> $p */
    private function rsaDecrypt(array $p, string $secret): string
    {
        $priv = @openssl_pkey_get_private($secret);
        if ($priv === false) {
            throw new RuntimeException('Private key RSA tidak valid.');
        }
        if (! openssl_private_decrypt(base64_decode((string) ($p['wrapped'] ?? '')), $aesKey, $priv, OPENSSL_PKCS1_OAEP_PADDING)) {
            throw new RuntimeException('Dekripsi RSA-OAEP gagal: private key salah.');
        }

        return $this->aesGcmDecrypt($p, $aesKey);
    }

    // ---- EC: ECDH / ECC-SECP256R1 (ECIES-style) ------------------------

    /** @return array{ephemeral:string,ct:string,iv:string,tag:string} */
    private function eciesEncrypt(string $plaintext, string $secret, string $algorithm): array
    {
        // Secret = recipient private PEM (generated flow) or public PEM.
        $peerPublic = null;
        $priv = @openssl_pkey_get_private($secret);
        if ($priv !== false) {
            $peerPublic = openssl_pkey_get_details($priv)['key'] ?? null;
        } else {
            $pub = @openssl_pkey_get_public($secret);
            $peerPublic = $pub === false ? null : (openssl_pkey_get_details($pub)['key'] ?? null);
        }
        if ($peerPublic === null) {
            throw new RuntimeException('Kunci EC tidak valid.');
        }
        $eph = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        if ($eph === false) {
            throw new RuntimeException('Gagal membuat ephemeral EC key.');
        }
        $shared = openssl_pkey_derive($peerPublic, $eph);
        if ($shared === false || $shared === '') {
            throw new RuntimeException('ECDH derive gagal di hosting ini.');
        }
        $details = openssl_pkey_get_details($eph);
        $fields = $this->aesGcmEncrypt($plaintext, hash('sha256', $algorithm.'|'.$shared, true));

        return ['ephemeral' => $details['key']] + $fields;
    }

    /** @param array<string,mixed> $p */
    private function eciesDecrypt(array $p, string $secret): string
    {
        $priv = @openssl_pkey_get_private($secret);
        if ($priv === false) {
            throw new RuntimeException('Private key EC tidak valid.');
        }
        // Algorithm label differs between ecdh/ecc; try both derivations for compatibility.
        foreach (['ecdh', 'ecc-secp256r1'] as $algorithm) {
            $shared = @openssl_pkey_derive((string) ($p['ephemeral'] ?? ''), $priv);
            if ($shared === false || $shared === '') {
                continue;
            }
            try {
                return $this->aesGcmDecrypt($p, hash('sha256', $algorithm.'|'.$shared, true));
            } catch (RuntimeException) {
                continue;
            }
        }
        throw new RuntimeException('Dekripsi ECDH/ECC gagal: private key salah atau payload berubah.');
    }

    // ---- phpseclib adapters: Twofish / Salsa20 / DES / RC4 (+HMAC) ----

    private function mac(string $secret, string $data): string
    {
        return hash_hmac('sha256', $data, hash('sha256', 'mac:'.$secret, true), true);
    }

    /** @param array<string,mixed> $p */
    private function verifyMac(array $p, string $secret): void
    {
        $ivBytes = isset($p['iv']) ? base64_decode((string) $p['iv']) : 'null';
        $expected = $this->mac($secret, base64_decode((string) ($p['ct'] ?? '')).$ivBytes);
        if (! hash_equals(base64_decode((string) ($p['mac'] ?? '')), $expected)) {
            throw new RuntimeException('Verifikasi HMAC gagal: kunci salah atau payload berubah.');
        }
    }

    /** @return array{ct:string,iv:string,mac:string} */
    private function twofishEncrypt(string $plaintext, string $secret): array
    {
        $iv = random_bytes(16);
        $cipher = new Twofish('cbc');
        $cipher->setKey($this->key32($secret));
        $cipher->setIV($iv);
        $ct = $cipher->encrypt($plaintext);

        return ['ct' => base64_encode($ct), 'iv' => base64_encode($iv), 'mac' => base64_encode($this->mac($secret, $ct.$iv))];
    }

    /** @param array<string,mixed> $p */
    private function twofishDecrypt(array $p, string $secret): string
    {
        $this->verifyMac($p, $secret);
        $cipher = new Twofish('cbc');
        $cipher->setKey($this->key32($secret));
        $cipher->setIV(base64_decode((string) $p['iv']));
        $pt = $cipher->decrypt(base64_decode((string) $p['ct']));
        if ($pt === false || $pt === '') {
            throw new RuntimeException('Dekripsi Twofish gagal.');
        }

        return $pt;
    }

    /** @return array{ct:string,iv:string,mac:string} */
    private function salsaEncrypt(string $plaintext, string $secret): array
    {
        $nonce = random_bytes(8);
        $cipher = new Salsa20;
        $cipher->setKey($this->key32($secret));
        $cipher->setNonce($nonce);
        $ct = $cipher->encrypt($plaintext);

        return ['ct' => base64_encode($ct), 'iv' => base64_encode($nonce), 'mac' => base64_encode($this->mac($secret, $ct.$nonce))];
    }

    /** @param array<string,mixed> $p */
    private function salsaDecrypt(array $p, string $secret): string
    {
        $this->verifyMac($p, $secret);
        $cipher = new Salsa20;
        $cipher->setKey($this->key32($secret));
        $cipher->setNonce(base64_decode((string) $p['iv']));
        $pt = $cipher->decrypt(base64_decode((string) ($p['ct'] ?? '')));
        if ($pt === false) {
            throw new RuntimeException('Dekripsi Salsa20 gagal.');
        }

        return $pt;
    }

    /** @return array{ct:string,iv:string,mac:string} */
    private function desEncrypt(string $plaintext, string $secret): array
    {
        $iv = random_bytes(8);
        $cipher = new DES('cbc');
        $cipher->setKey(substr($this->key32($secret), 0, 8));
        $cipher->setIV($iv);
        $ct = $cipher->encrypt($plaintext);

        return ['ct' => base64_encode($ct), 'iv' => base64_encode($iv), 'mac' => base64_encode($this->mac($secret, $ct.$iv))];
    }

    /** @param array<string,mixed> $p */
    private function desDecrypt(array $p, string $secret): string
    {
        $this->verifyMac($p, $secret);
        $cipher = new DES('cbc');
        $cipher->setKey(substr($this->key32($secret), 0, 8));
        $cipher->setIV(base64_decode((string) $p['iv']));
        $pt = $cipher->decrypt(base64_decode((string) ($p['ct'] ?? '')));
        if ($pt === false || $pt === '') {
            throw new RuntimeException('Dekripsi DES-CBC gagal.');
        }

        return $pt;
    }

    /** @return array{ct:string,mac:string} */
    private function rc4Encrypt(string $plaintext, string $secret): array
    {
        $cipher = new RC4;
        $cipher->setKey(hash('sha256', $secret, true));
        $ct = $cipher->encrypt($plaintext);

        return ['ct' => base64_encode($ct), 'mac' => base64_encode($this->mac($secret, $ct.'null'))];
    }

    /** @param array<string,mixed> $p */
    private function rc4Decrypt(array $p, string $secret): string
    {
        // verifyMac uses iv??'null' which matches rc4Encrypt's mac input.
        $this->verifyMac($p, $secret);
        $cipher = new RC4;
        $cipher->setKey(hash('sha256', $secret, true));
        $pt = $cipher->decrypt(base64_decode((string) ($p['ct'] ?? '')));
        if ($pt === false) {
            throw new RuntimeException('Dekripsi RC4 gagal.');
        }

        return $pt;
    }

    // ---- ElGamal (BCMath textbook, per-chunk ephemeral) ----------------
    // p = 2^255 - 19 (prime), g = 2. Each 31-byte chunk m < p is encrypted
    // with a fresh ephemeral k: c1=g^k mod p, c2=m*y^k mod p.

    private const ELGAMAL_P = '57896044618658097711785492504343953926634992332820282019728792003956564819949';

    private const ELGAMAL_G = '2';

    /** @return array{p:string,g:string,x:string,y:string} */
    private function elgamalGenerateKeyPair(): array
    {
        $p = self::ELGAMAL_P;
        $xBytes = random_bytes(32);
        // x in [1, p-2]
        $x = $this->bytesToInt($xBytes);
        $pMinus2 = bcsub($p, '2');
        if (bccomp($x, $pMinus2) > 0) {
            $x = bcmod($x, $pMinus2);
        }
        if ($x === '0') {
            $x = '1';
        }

        return ['p' => $p, 'g' => self::ELGAMAL_G, 'x' => $x, 'y' => bcpowmod(self::ELGAMAL_G, $x, $p)];
    }

    /** @return array{chunks:array<int,array{c1:string,c2:string}>} */
    private function elgamalEncrypt(string $plaintext, string $secret): array
    {
        $key = $this->parseElgamalSecret($secret);
        $p = $key['p'];
        $g = $key['g'];
        $y = $key['y'];
        $chunks = [];
        // Prefix length so empty plaintext still round-trips.
        $data = pack('N', strlen($plaintext)).$plaintext;
        foreach (str_split($data, 31) as $chunk) {
            $m = $this->bytesToInt($chunk);
            $kBytes = random_bytes(16);
            $k = bcadd($this->bytesToInt($kBytes), '1');
            $pMinus1 = bcsub($p, '1');
            $k = bcmod($k, bcsub($pMinus1, '1'));
            if ($k === '0') {
                $k = '1';
            }
            $c1 = bcpowmod($g, $k, $p);
            $c2 = bcmul($m, bcpowmod($y, $k, $p));
            $c2 = bcmod($c2, $p);
            $chunks[] = ['c1' => $c1, 'c2' => $c2, 'len' => strlen($chunk)];
        }

        return ['chunks' => $chunks];
    }

    /** @param array<string,mixed> $p */
    private function elgamalDecrypt(array $p, string $secret): string
    {
        $key = $this->parseElgamalSecret($secret);
        $prime = $key['p'];
        $x = $key['x'];
        $data = '';
        foreach ((array) ($p['chunks'] ?? []) as $chunk) {
            $c1 = (string) ($chunk['c1'] ?? '0');
            $c2 = (string) ($chunk['c2'] ?? '0');
            // m = c2 * (c1^x)^(p-2) mod p  (inverse via Fermat)
            $s = bcpowmod($c1, $x, $prime);
            $sInv = bcpowmod($s, bcsub($prime, '2'), $prime);
            $m = bcmod(bcmul($c2, $sInv), $prime);
            $data .= $this->intToBytes($m, (int) ($chunk['len'] ?? 31));
        }
        if (strlen($data) < 4) {
            throw new RuntimeException('Payload ElGamal tidak valid.');
        }
        $len = unpack('N', substr($data, 0, 4))[1];

        return substr($data, 4, $len);
    }

    /** @return array{p:string,g:string,x:string,y:string} */
    private function parseElgamalSecret(string $secret): array
    {
        $decoded = json_decode($secret, true);
        if (! is_array($decoded) || ! isset($decoded['y'])) {
            throw new RuntimeException('Kunci ElGamal tidak valid: gunakan JSON hasil Generate (berisi p,g,x,y).');
        }
        if (! isset($decoded['x'])) {
            // Public-only key may encrypt but not decrypt; generation always includes x here (demo flow).
            $decoded['x'] = '0';
        }

        return [
            'p' => (string) ($decoded['p'] ?? self::ELGAMAL_P),
            'g' => (string) ($decoded['g'] ?? self::ELGAMAL_G),
            'x' => (string) $decoded['x'],
            'y' => (string) $decoded['y'],
        ];
    }

    private function bytesToInt(string $bytes): string
    {
        $result = '0';
        foreach (str_split($bytes) as $byte) {
            $result = bcadd(bcmul($result, '256'), (string) ord($byte));
        }

        return $result;
    }

    private function intToBytes(string $int, int $length): string
    {
        $hex = '';
        $n = $int;
        while (bccomp($n, '0') > 0) {
            $q = bcdiv($n, '4294967296', 0);
            $r = bcsub($n, bcmul($q, '4294967296'));
            $hex = str_pad(dechex((int) $r), 8, '0', STR_PAD_LEFT).$hex;
            $n = $q;
        }
        $bin = $hex === '' ? '' : (hex2bin($hex) ?: '');
        $padded = str_pad($bin, $length, "\0", STR_PAD_LEFT);

        return $length > 0 && strlen($padded) > $length ? substr($padded, -$length) : $padded;
    }
}
