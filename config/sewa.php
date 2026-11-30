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
        'medium' => 0.35,   // skor >= 0,35 => MEDIUM
        'high' => 0.70,   // skor >= 0,70 => HIGH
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
    | Indikator aturan (Tabel 2). 'label' dan 'reason' tampil ke pengguna (bahasa Inggris).
    | Pola memakai regex PHP/JavaScript yang sama (tanpa flag), dicocokkan pada
    | teks huruf kecil yang sudah disamarkan. Pola Inggris dan Indonesia sama-sama dipakai.
    */
    'rules' => [
        'otp' => [
            'label' => 'OTP', 'weight' => 0.50, 'critical' => true,
            'reason' => 'Mentions an OTP, PIN, or password',
            'patterns' => ['\\botp\\b', 'one[- ]time (?:password|code)', 'verification code', 'security code', 'activation code', '\\bpin\\b', 'password', 'passcode', '\\bcvv\\b',
                'kode verifikasi', 'kode (?:rahasia|keamanan|aktivasi)', 'kata sandi'],
        ],
        'apk' => [
            'label' => 'APK', 'weight' => 0.50, 'critical' => true,
            'reason' => 'Asks you to install an app or .apk file from outside the official store',
            'tip' => 'Never install .apk files from a chat. Only download apps from the Play Store or App Store.',
            'patterns' => ['\\.apk\\b', '\\bapk\\b', '(?:install|download|get) (?:the |our |this )?app\\b',
                '(?:pasang|instal|unduh) (?:aplikasi|app)'],
        ],
        'link' => [
            'label' => 'Link', 'weight' => 0.20, 'critical' => false,
            'reason' => 'Contains a link',
            'patterns' => ['https?:\\/\\/', '\\bwww\\.', '\\b(?:bit\\.ly|s\\.id|tinyurl\\.com|t\\.ly|cutt\\.ly|wa\\.me)\\/', '\\b[a-z0-9-]+\\.(?:com|id|net|org|xyz|top|info|co|uk|site|online|link)(?:\\/|\\b)'],
        ],
        'urgency' => [
            'label' => 'Urgency', 'weight' => 0.20, 'critical' => false,
            'reason' => 'Pressures you to act quickly',
            'patterns' => ['\\burgent', 'immediately', 'right now', 'act now', '\\btoday\\b', 'expires?', 'expiring', 'final (?:notice|chance|attempt)', 'last chance', 'within 24 hours', 'suspended', 'blocked', 'deadline', 'asap',
                'segera', 'diblokir', 'batas waktu', 'hari ini juga', 'sekarang juga', 'hangus'],
        ],
        'prize' => [
            'label' => 'Prize', 'weight' => 0.20, 'critical' => false,
            'reason' => 'Promises a prize or reward',
            'patterns' => ['\\bwon\\b', '\\bwin\\b', 'winner', '\\bprize', 'congratulations', 'selected', 'reward', '\\bbonus', 'free entry', 'cash ?back', 'gift ?card', 'jackpot', 'lottery',
                'menang', 'undian', 'terpilih', 'hadiah', 'selamat!'],
        ],
        'transfer' => [
            'label' => 'Transfer', 'weight' => 0.20, 'critical' => false,
            'reason' => 'Asks for a transfer or an upfront fee',
            'patterns' => ['transfer', 'send (?:me )?(?:money|cash|funds)', 'wire', 'processing fee', 'admin(?:istration)? fee', 'upfront', 'top ?up', 'pay (?:a|the) fee', 'tokenrekening',
                '\\btf\\b', 'kirim (?:uang|dana)', 'biaya (?:admin|administrasi|pendaftaran)'],
        ],
        'impersonation' => [
            'label' => 'Impersonation', 'weight' => 0.15, 'critical' => false,
            'reason' => 'Claims to be from a bank, courier, customs, police, or tax office',
            'patterns' => ['\\bbank\\b', 'customer service', 'courier', 'delivery', 'customs', 'police', '\\btax\\b', 'officer', '\\bhmrc\\b', '\\birs\\b',
                'petugas', 'kurir', 'bea cukai', 'polisi', 'pajak', '\\bojk\\b'],
        ],
        'job' => [
            'label' => 'Job offer', 'weight' => 0.20, 'critical' => false,
            'reason' => 'Offers online work with commissions or daily pay',
            'patterns' => ['job offer', 'work from home', 'part[- ]time', 'commission', 'daily (?:pay|salary|income)', 'earn (?:up to|\\$|£|rp)', 'like (?:and|&) subscribe', 'hiring',
                'lowongan', 'kerja (?:online|paruh waktu|sampingan)', 'komisi', 'gaji harian'],
        ],
        'relative' => [
            'label' => 'Relative', 'weight' => 0.20, 'critical' => false,
            'reason' => 'Claims to be a relative with a new number and asks for money',
            'tip' => 'Call your relative on their old number before sending anything.',
            // Harus ada kedua bagian: nomor baru DAN permintaan uang (dicek di RiskScorer)
            'patterns' => ['new number', 'changed my number', '(?:lost|broke) my phone', 'phone (?:is )?(?:broken|lost)',
                'nomor baru', 'no baru', 'ganti nomor', 'hp (?:hilang|rusak)'],
            'requires' => ['transfer', 'send', 'borrow', 'lend', 'money', 'pay you back', '£', '\\$', 'pinjam', 'kirim', 'ganti', '\\bjuta\\b', '\\brp'],
        ],
    ],

    // Saran per tingkat (Tabel 3), tampil ke pengguna
    'advice' => [
        'LOW' => 'Still check the sender before opening links or sending money.',
        'MEDIUM' => 'Do not reply or open any links. Contact the organisation through its official channels.',
        'HIGH' => 'Do not click any links or send codes or money. Block and report the sender.',
    ],
];
