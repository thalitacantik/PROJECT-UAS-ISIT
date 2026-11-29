<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Catatan bahwa ada permintaan HAPUS. Hanya waktunya, tanpa ID pengguna. */
class DeletionLog extends Model
{
    public $timestamps = false;
    protected $fillable = ['deleted_at'];
    protected $casts = ['deleted_at' => 'datetime'];
}
