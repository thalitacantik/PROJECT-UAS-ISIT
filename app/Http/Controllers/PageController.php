<?php

namespace App\Http\Controllers;

use App\Models\Setting;

class PageController extends Controller
{
    public function landing()
    {
        $s = Setting::current();

        $thresholds = ['medium' => $s['threshold_medium'], 'high' => $s['threshold_high']];

        return view('landing', [
            'waUrl' => self::waUrl(),
            'thresholds' => $thresholds,
            // Aturan dikirim ke browser agar simulasi memakai aturan yang sama dengan server
            'simConfig' => [
                'rules' => config('sewa.rules'),
                'thresholds' => $thresholds,
                'advice' => config('sewa.advice'),
                'floor' => config('sewa.critical_floor'),
            ],
        ]);
    }

    public function privacy()
    {
        return view('privacy', ['waUrl' => self::waUrl()]);
    }

    /** Link WhatsApp asli bila nomor sudah diisi di .env, jika belum ke simulator. */
    public static function waUrl(): string
    {
        $n = config('sewa.wa_number');

        return $n ? 'https://wa.me/'.preg_replace('/\D/', '', $n).'?text=Halo' : route('chat');
    }
}
