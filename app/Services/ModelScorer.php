<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Titik integrasi model machine learning (P pada rumus S = 0,8P + 0,2A).
 *
 * Dua cara:
 * 1. SEWA_MODEL_URL diisi  -> memanggil layanan FastAPI (ml/service.py).
 * 2. SEWA_MODEL_URL kosong -> membaca ml/sewa_model.json hasil
 *    ml/train.py dan menghitung TF-IDF + Regresi Logistik langsung di PHP.
 *
 * Jika model tidak tersedia, predict() mengembalikan null dan SEWA hanya
 * memakai aturan indikator.
 */
class ModelScorer
{
    private ?array $model = null;
    private bool $loaded = false;

    public function available(): bool
    {
        return config('sewa.model_url') || $this->load() !== null;
    }

    public function version(): string
    {
        if (config('sewa.model_url')) {
            return 'api';
        }

        return $this->load()['version'] ?? 'v0.1';
    }

    public function meta(): ?array
    {
        $m = $this->load();

        return $m ? array_diff_key($m, ['vocab' => 1]) : null;
    }

    /**
     * @return array{p: float, top_terms: array<int,string>}|null
     */
    public function predict(string $maskedText): ?array
    {
        if ($url = config('sewa.model_url')) {
            try {
                $res = Http::timeout(3)->post($url, ['text' => $maskedText]);
                if ($res->ok()) {
                    return ['p' => (float) $res->json('p'), 'top_terms' => (array) $res->json('top_terms', [])];
                }
            } catch (\Throwable $e) {
                Log::warning('Layanan model tidak bisa dihubungi: '.$e->getMessage());
            }

            return null;
        }

        $model = $this->load();
        if (! $model) {
            return null;
        }

        // Tokenisasi sama dengan TfidfVectorizer: huruf kecil, token >= 2 karakter, 1-2 gram
        preg_match_all('/\b\w\w+\b/u', mb_strtolower($maskedText), $m);
        $tokens = $m[0];
        $terms = $tokens;
        for ($i = 0; $i < count($tokens) - 1; $i++) {
            $terms[] = $tokens[$i].' '.$tokens[$i + 1];
        }

        $counts = [];
        foreach ($terms as $t) {
            if (isset($model['vocab'][$t])) {
                $counts[$t] = ($counts[$t] ?? 0) + 1;
            }
        }

        // tf sublinear (1 + ln tf) * idf, lalu normalisasi L2
        $weights = [];
        $norm = 0.0;
        foreach ($counts as $t => $c) {
            $w = (1 + log($c)) * $model['vocab'][$t][0];
            $weights[$t] = $w;
            $norm += $w * $w;
        }
        $norm = sqrt($norm) ?: 1.0;

        $z = $model['intercept'];
        $contrib = [];
        foreach ($weights as $t => $w) {
            $c = ($w / $norm) * $model['vocab'][$t][1];
            $z += $c;
            $contrib[$t] = $c;
        }
        arsort($contrib);
        $top = array_keys(array_filter($contrib, fn ($c) => $c > 0.3));

        return ['p' => 1 / (1 + exp(-$z)), 'top_terms' => array_slice($top, 0, 3)];
    }

    private function load(): ?array
    {
        if (! $this->loaded) {
            $this->loaded = true;
            $path = config('sewa.model_path');
            if ($path && is_file($path)) {
                $this->model = json_decode(file_get_contents($path), true) ?: null;
            }
        }

        return $this->model;
    }
}
