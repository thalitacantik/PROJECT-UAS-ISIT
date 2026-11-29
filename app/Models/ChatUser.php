<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pengguna chat. Hanya ID tersamar (HMAC) dan waktu persetujuan, tanpa nomor asli. */
class ChatUser extends Model
{
    protected $primaryKey = 'id_hash';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id_hash', 'consented_at'];
    protected $casts = ['consented_at' => 'datetime'];
}
