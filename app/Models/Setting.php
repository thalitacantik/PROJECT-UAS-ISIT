<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan yang bisa diubah pengelola lewat dashboard (ambang, bobot model,
 * pemakaian model). Jika belum pernah diubah, dipakai nilai di config/sewa.php.
 */
class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    public static function defaults(): array
    {
        return [
            'threshold_sedang' => (float) config('sewa.thresholds.sedang'),
            'threshold_tinggi' => (float) config('sewa.thresholds.tinggi'),
            'model_weight' => (float) config('sewa.model_weight'),
            'use_model' => (bool) config('sewa.use_model'),
        ];
    }

    /** Semua pengaturan aktif: nilai database menimpa nilai bawaan. */
    public static function current(): array
    {
        $values = self::defaults();
        try {
            if (Schema::hasTable('settings')) {
                $stored = Cache::rememberForever('sewa.settings', fn () => self::pluck('value', 'key')->all());
                foreach ($stored as $k => $v) {
                    if (array_key_exists($k, $values)) {
                        $values[$k] = is_bool($values[$k]) ? (bool) (int) $v : (float) $v;
                    }
                }
            }
        } catch (\Throwable) {
            // Database belum siap (mis. sebelum migrate): pakai nilai bawaan.
        }

        return $values;
    }

    public static function put(string $key, $value): void
    {
        self::updateOrCreate(['key' => $key], ['value' => (string) (is_bool($value) ? (int) $value : $value)]);
        Cache::forget('sewa.settings');
    }
}
