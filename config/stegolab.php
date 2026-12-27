<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Kelompok
    |--------------------------------------------------------------------------
    | 'photo' is optional: when the file exists under public/ it is shown,
    | otherwise an initials avatar is rendered automatically.
    */
    'members' => [
        ['name' => 'Alam Fahlevi Pranata', 'nim' => '240170076', 'photo' => 'images/members/alam-fahlevi-pranata.jpg'],
        ['name' => 'Gilang Akbar Hadikosyah', 'nim' => '240170133', 'photo' => 'images/members/gilang-akbar-hadikosyah.jpg'],
        ['name' => 'Alif Auriza', 'nim' => '240170176', 'photo' => 'images/members/alif-auriza.jpg'],
        ['name' => 'Ale Akbar Putra Saragih', 'nim' => '240170005', 'photo' => 'images/members/ale-akbar-putra-saragih.jpg'],
        ['name' => 'Cut Tarina', 'nim' => '240170149', 'photo' => 'images/members/cut-tarina.jpg'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Arsip Jurnal
    |--------------------------------------------------------------------------
    | Files live in storage/app/journals/ (local disk). The download route
    | only serves slugs whitelisted here; filenames come from this config,
    | never from user input, which prevents path traversal.
    */
    'journals' => [
        [
            'slug' => 'jurnal-1',
            'title' => 'Rancang Bangun SSSST: Sistem Pengamanan File Berbasis Web Menggunakan Enkripsi Hibrida AES, ChaCha20, dan RSA dengan Verifikasi Integritas SHA-256',
            'file' => 'jurnal-1-sssst.pdf',
            'methods' => ['AES-256-GCM', 'ChaCha20-Poly1305', 'RSA-OAEP', 'SHA-256'],
        ],
        [
            'slug' => 'jurnal-2',
            'title' => 'Implementasi Aplikasi Pesan Aman dengan Pertukaran Kunci Diffie-Hellman, Kurva Eliptik (ECC), serta Enkripsi Twofish dan Salsa20',
            'file' => 'jurnal-2-cipherguard.pdf',
            'methods' => ['Twofish-CBC', 'Salsa20', 'ECDH', 'ECC SECP256R1'],
        ],
        [
            'slug' => 'jurnal-3',
            'title' => 'Analisis Kinerja Kriptografi Hybrid DES, RC4, ElGamal, dan HMAC pada Aplikasi Simulasi Kriptona',
            'file' => 'jurnal-3-kriptona.pdf',
            'methods' => ['DES-CBC', 'RC4', 'ElGamal', 'HMAC-SHA-256'],
        ],
    ],
];
