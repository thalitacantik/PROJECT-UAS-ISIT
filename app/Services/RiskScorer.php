<?php

namespace App\Services;

use App\Models\Setting;

/**
 * Penilai risiko SEWA (laporan bagian 2.4).
 *
 *   A = jumlah bobot indikator yang terpenuhi (maksimal 1,0)
 *   P = probabilitas model (jika model dipakai)
 *   S = wP * P + (1 - wP) * A      bila model dipakai
 *       (dengan rule_floor aktif: S = maks(rumus di atas, A))
 *   S = A                          bila hanya aturan
 *   Jika indikator kritis (OTP/APK) terpenuhi, S minimal 0,50.
 *
 * Tingkat: RENDAH < ambang SEDANG <= SEDANG < ambang TINGGI <= TINGGI.
 */
class RiskScorer
{
    public function __construct(
        private MessageMasker $masker,
        private ModelScorer $model,
    ) {}

    /**
     * @return array{score: float, level: string, indicators: array<int,string>, reasons: array<int,string>,
     *               advice: string, rule_score: float, model_p: float|null, model_version: string, top_terms: array}
     */
    public function score(string $text): array
    {
        $settings = Setting::current();
        $masked = $this->masker->mask($text);
        $lower = mb_strtolower($masked);

        $indicators = $this->matchRules($lower);
        $rules = config('sewa.rules');

        $a = min(1.0, array_sum(array_map(fn ($k) => $rules[$k]['weight'], $indicators)));
        $hasCritical = (bool) array_filter($indicators, fn ($k) => $rules[$k]['critical']);

        $p = null;
        $topTerms = [];
        $version = 'v0.1';
        if ($settings['use_model'] && ($pred = $this->model->predict($masked))) {
            $p = $pred['p'];
            // Kata pendorong yang ditampilkan ke pengguna: buang angka dan token samaran
            $topTerms = array_values(array_filter($pred['top_terms'],
                fn ($t) => ! preg_match('/^[\d\s]+$|token/', $t)));
            $version = $this->model->version();
            $w = $settings['model_weight'];
            $s = $w * $p + (1 - $w) * $a;
            if (config('sewa.rule_floor')) {
                $s = max($s, $a);
            }
        } else {
            $s = $a;
        }

        if ($hasCritical) {
            $s = max($s, (float) config('sewa.critical_floor'));
        }
        $s = round(min(1.0, $s), 4);

        $level = $this->level($s, $settings);

        $reasons = array_map(fn ($k) => $rules[$k]['reason'], $indicators);
        foreach ($topTerms as $term) {
            $reasons[] = 'Memuat kata yang sering muncul pada pesan berisiko: "'.$term.'"';
        }

        $advice = config("sewa.advice.$level");
        if ($level !== 'RENDAH') {
            foreach ($indicators as $k) {
                if (! empty($rules[$k]['tip'])) {
                    $advice .= ' '.$rules[$k]['tip'];
                }
            }
        }

        return [
            'score' => $s,
            'level' => $level,
            'indicators' => $indicators,
            'reasons' => $reasons,
            'advice' => $advice,
            'rule_score' => round($a, 4),
            'model_p' => $p === null ? null : round($p, 4),
            'model_version' => $version,
            'top_terms' => $topTerms,
        ];
    }

    public function level(float $score, ?array $settings = null): string
    {
        $settings ??= Setting::current();

        return match (true) {
            $score >= $settings['threshold_tinggi'] => 'TINGGI',
            $score >= $settings['threshold_sedang'] => 'SEDANG',
            default => 'RENDAH',
        };
    }

    /** @return array<int,string> kunci indikator yang terpenuhi, urut sesuai Tabel 2 */
    public function matchRules(string $lowerText): array
    {
        $found = [];
        foreach (config('sewa.rules') as $key => $rule) {
            if (! $this->any($rule['patterns'], $lowerText)) {
                continue;
            }
            if (! empty($rule['requires']) && ! $this->any($rule['requires'], $lowerText)) {
                continue;
            }
            $found[] = $key;
        }

        return $found;
    }

    private function any(array $patterns, string $text): bool
    {
        foreach ($patterns as $p) {
            if (preg_match('/'.$p.'/u', $text)) {
                return true;
            }
        }

        return false;
    }
}
