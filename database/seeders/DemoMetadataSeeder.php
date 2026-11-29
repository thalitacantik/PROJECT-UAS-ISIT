<?php

namespace Database\Seeders;

use App\Models\AnalysisLog;
use App\Models\DeletionLog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Data ILUSTRASI untuk dashboard (7 hari terakhir), seperti yang dijelaskan
 * di laporan Gambar 8. Bukan data pengguna sungguhan.
 */
class DemoMetadataSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(11); // Kelompok 11: hasil acak selalu sama
        $users = array_map(fn () => hash('sha256', (string) mt_rand()), range(1, 60));

        // Peluang tiap indikator muncul pada pesan berisiko (mengikuti ilustrasi Figma)
        $freq = ['tautan' => .72, 'desakan' => .54, 'hadiah' => .41, 'transfer' => .33, 'otp' => .26,
                 'identitas' => .18, 'kerabat' => .14, 'kerja' => .11, 'apk' => .07];

        $rows = [];
        for ($d = 6; $d >= 0; $d--) {
            $day = Carbon::today()->subDays($d);
            $count = $d === 0 ? min(140, (int) (now()->hour * 6 + 20)) : mt_rand(150, 200);
            for ($i = 0; $i < $count; $i++) {
                $r = mt_rand(1, 100);
                $level = $r <= 18 ? 'TINGGI' : ($r <= 40 ? 'SEDANG' : 'RENDAH');
                $ind = [];
                if ($level !== 'RENDAH') {
                    foreach ($freq as $k => $p) {
                        if (mt_rand(1, 100) <= $p * 100) {
                            $ind[] = $k;
                        }
                    }
                } elseif (mt_rand(1, 100) <= 25) {
                    $ind[] = 'tautan';
                }
                $score = match ($level) {
                    'TINGGI' => mt_rand(70, 100) / 100,
                    'SEDANG' => mt_rand(35, 69) / 100,
                    default => mt_rand(0, 34) / 100,
                };
                $at = $day->copy()->addSeconds(mt_rand(0, $d === 0 ? max(60, now()->secondsSinceMidnight()) : 86399));
                $rows[] = [
                    'user_hash' => $users[array_rand($users)],
                    'level' => $level,
                    'score' => $score,
                    'indicators' => json_encode($ind),
                    'model_version' => 'v0.1',
                    'response_ms' => mt_rand(900, 4200),
                    'channel' => 'demo',
                    'created_at' => $at,
                    'updated_at' => $at,
                ];
            }
            for ($h = 0; $h < mt_rand(1, 4); $h++) {
                DeletionLog::create(['deleted_at' => $day->copy()->addHours(mt_rand(8, 22))]);
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            AnalysisLog::insert($chunk);
        }
    }
}
