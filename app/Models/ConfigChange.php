<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Riwayat perubahan ambang/bobot: siapa, kapan, nilai lama dan baru. */
class ConfigChange extends Model
{
    protected $fillable = ['user_name', 'setting', 'old_value', 'new_value'];
}
