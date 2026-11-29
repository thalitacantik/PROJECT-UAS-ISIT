<?php

namespace App\Services;

/**
 * Mengubah nomor WhatsApp menjadi ID tersamar dengan HMAC-SHA256 berkunci rahasia.
 * Nomor yang sama selalu menghasilkan ID yang sama (agar persetujuan dan
 * pembatasan laju tetap berfungsi), tetapi nomor asli tidak bisa dikembalikan
 * tanpa kunci. Nomor asli tidak pernah disimpan.
 */
class UserHasher
{
    public function hash(string $phoneOrSession): string
    {
        $key = (string) config('sewa.hmac_key');

        return hash_hmac('sha256', trim($phoneOrSession), $key);
    }

    /** Bentuk pendek untuk tampilan dashboard, mis. "a91f…c3". */
    public static function short(string $hash): string
    {
        return substr($hash, 0, 4).'…'.substr($hash, -2);
    }
}
