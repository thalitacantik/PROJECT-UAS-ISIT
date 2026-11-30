<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi SEWA
|--------------------------------------------------------------------------
| Nilai di sini adalah nilai AWAL. Ambang dan bobot model bisa diubah oleh
| pengelola lewat dashboard (disimpan di tabel settings), tanpa mengubah kode.
| Sumber: Laporan Kelompok 11, Tabel 2 dan Tabel 3.
*/

return [

    // Ambang tingkat risiko (Tabel 3)
    'thresholds' => [
        'sedang' => 0.35,   // skor >= 0,35 => SEDANG
        'tinggi' => 0.70,   // skor >= 0,70 => TINGGI
    ],

    // S = wP * P + (1 - wP) * A   (wP awal 0,80)
    'model_weight' => 0.80,

    // Jika aturan kritis terpenuhi, skor dinaikkan minimal ke nilai ini
    'critical_floor' => 0.50,

    // Model ML (Regresi Logistik dari dataset/spam_sms.csv) aktif secara bawaan.
    // Bisa dimatikan dari dashboard atau dengan SEWA_USE_MODEL=false.
    'use_model' => env('SEWA_USE_MODEL', true),

    // true  = skor akhir tidak pernah di bawah skor aturan A: S = maks(0,8P + 0,2A, A).
    //         Menjaga pola Tabel 2 (mis. undian + OTP) tetap terdeteksi walau
    //         model tidak mengenali kosakatanya.
    // false = rumus laporan murni: S = 0,8P + 0,2A.
    'rule_floor' => env('SEWA_RULE_FLOOR', true),

    // Jika diisi (mis. http://127.0.0.1:8001/score), Laravel memanggil layanan
    // FastAPI di folder ml/. Jika kosong, dipakai berkas JSON hasil ml/train.py.
    'model_url' => env('SEWA_MODEL_URL'),
    'model_path' => base_path('ml/sewa_model.json'),
    'metrics_path' => base_path('ml/metrics.json'),

    // Kunci rahasia untuk menyamarkan nomor pengguna (HMAC-SHA256)
    'hmac_key' => env('SEWA_HMAC_KEY', env('APP_KEY')),

    // Pembatasan laju: maksimal N pesan per X detik per ID tersamar
    'rate_limit' => [
        'max' => (int) env('SEWA_RATE_MAX', 10),
        'seconds' => (int) env('SEWA_RATE_SECONDS', 300),
    ],

    // Nomor WhatsApp bisnis SEWA (format 62812xxxx). Kosong = tombol diarahkan ke simulator.
    'wa_number' => env('SEWA_WA_NUMBER'),

    // WhatsApp Cloud API (untuk nanti). Dipakai oleh route /webhook/whatsapp.
    'whatsapp' => [
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),
        'app_secret' => env('WHATSAPP_APP_SECRET'),
    ],

    /*
    | Indikator aturan (Tabel 2). 'reason' adalah kalimat yang tampil di balasan.
    | Pola memakai regex PHP/JavaScript yang sama (tanpa flag), dicocokkan pada
    | teks huruf kecil yang sudah disamarkan.
    */
    'rules' => [
        'otp' => [
            'label' => 'OTP', 'weight' => 0.50, 'critical' => true,
            'reason' => 'Pesan menyinggung kode OTP, PIN, atau kata sandi',
            'patterns' => ['\\botp\\b', 'kode verifikasi', 'kode (?:rahasia|keamanan|aktivasi)', '\\bpin\\b', 'kata sandi', 'password', '\\bcvv\\b', 'verification code'],
        ],
        'apk' => [
            'label' => 'APK', 'weight' => 0.50, 'critical' => true,
            'reason' => 'Mengajak memasang aplikasi atau berkas .apk dari luar toko resmi',
            'tip' => 'Jangan pasang berkas .apk dari chat. Unduh aplikasi hanya dari Play Store atau App Store.',
            'patterns' => ['\\.apk\\b', '\\bapk\\b', '(?:pasang|install|instal|unduh|download) (?:aplikasi|app)'],
        ],
        'tautan' => [
            'label' => 'Tautan', 'weight' => 0.20, 'critical' => false,
            'reason' => 'Memuat tautan',
            'patterns' => ['https?:\\/\\/', '\\bwww\\.', '\\b(?:bit\\.ly|s\\.id|tinyurl\\.com|t\\.ly|cutt\\.ly|wa\\.me)\\/', '\\b[a-z0-9-]+\\.(?:com|id|net|org|xyz|top|info|co|site|online|link)(?:\\/|\\b)'],
        ],
        'desakan' => [
            'label' => 'Desakan', 'weight' => 0.20, 'critical' => false,
            'reason' => 'Menekan Anda agar bertindak cepat',
            'patterns' => ['segera', 'diblokir', 'blokir', 'batas waktu', 'hari ini juga', 'sekarang juga', 'hangus', 'terakhir', 'dalam 24 jam', '\\burgent\\b', 'immediately', 'expires?'],
        ],
        'hadiah' => [
            'label' => 'Hadiah', 'weight' => 0.20, 'critical' => false,
            'reason' => 'Menjanjikan hadiah',
            'patterns' => ['menang', 'undian', 'bonus', 'terpilih', 'hadiah', 'selamat!', 'cashback', '\\bwon\\b', '\\bwin\\b', '\\bprize\\b', 'winner', 'free entry'],
        ],
        'transfer' => [
            'label' => 'Transfer', 'weight' => 0.20, 'critical' => false,
            'reason' => 'Meminta transfer atau biaya di muka',
            'patterns' => ['transfer', '\\btf\\b', 'kirim (?:uang|dana)', 'biaya (?:admin|administrasi|pendaftaran)', 'top ?up', '\\bdp\\b', 'tokenrekening'],
        ],
        'identitas' => [
            'label' => 'Identitas', 'weight' => 0.15, 'critical' => false,
            'reason' => 'Mengaku sebagai petugas bank, kurir, bea cukai, polisi, atau pajak',
            'patterns' => ['petugas', '\\bcs\\b', 'customer service', 'pihak bank', '\\bbank\\b', 'kurir', 'bea cukai', 'polisi', 'pajak', '\\bojk\\b'],
        ],
        'kerja' => [
            'label' => 'Kerja', 'weight' => 0.20, 'critical' => false,
            'reason' => 'Menawarkan kerja online dengan komisi atau gaji harian',
            'patterns' => ['lowongan', 'kerja (?:online|paruh waktu|sampingan)', 'part ?time', 'komisi', 'gaji harian', 'like (?:dan|&) subscribe', 'penghasilan'],
        ],
        'kerabat' => [
            'label' => 'Kerabat', 'weight' => 0.20, 'critical' => false,
            'reason' => 'Mengaku kerabat dengan nomor baru dan meminta transfer',
            // Harus ada kedua bagian: nomor baru DAN permintaan uang (dicek di RiskScorer)
            'patterns' => ['nomor baru', 'no baru', 'ganti nomor', 'nomor (?:lama|ini) (?:hilang|rusak)', 'hp (?:hilang|rusak)'],
            'tip' => 'Hubungi kerabat lewat nomor lama sebelum mengirim apa pun.',
            'requires' => ['transfer', 'pinjam', 'kirim', 'ganti', 'butuh uang', '\\bjuta\\b', '\\brp'],
        ],
    ],

    // Saran per tingkat (Tabel 3)
    'advice' => [
        'RENDAH' => 'Tetap periksa pengirim sebelum membuka tautan atau mengirim uang.',
        'SEDANG' => 'Jangan membalas atau membuka tautan. Hubungi pihak terkait lewat kanal resmi.',
        'TINGGI' => 'Jangan klik tautan dan jangan kirim kode atau uang apa pun. Blokir dan laporkan nomor pengirim.',
    ],
];
