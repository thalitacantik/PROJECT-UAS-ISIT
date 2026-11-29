<?php

namespace App\Services;

/**
 * Menyamarkan data pribadi di dalam isi pesan SEBELUM dianalisis.
 * Nomor telepon, email, dan nomor rekening diganti token (Tabel 4 laporan).
 *
 * Regex di sini harus sama dengan fungsi mask() di ml/train.py dan
 * public/js/sewa-rules.js, supaya data latih dan data layanan diperlakukan sama.
 */
class MessageMasker
{
    public const EMAIL = '/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/';
    public const PHONE = '/(?:\+62|62|0)8[0-9][0-9\s-]{6,13}[0-9]/';
    public const ACCOUNT = '/\b[0-9][0-9\s-]{8,20}[0-9]\b/';

    public function mask(string $text): string
    {
        $text = preg_replace(self::EMAIL, ' tokenemail ', $text);
        $text = preg_replace(self::PHONE, ' tokennomor ', $text);
        $text = preg_replace(self::ACCOUNT, ' tokenrekening ', $text);

        return trim(preg_replace('/\s+/u', ' ', $text));
    }
}
