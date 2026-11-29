<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Services\RiskScorer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiskScorerTest extends TestCase
{
    use RefreshDatabase;

    private function score(string $text): array
    {
        return app(RiskScorer::class)->score($text);
    }

    public function test_contoh_undian_otp_dari_laporan_tinggi(): void
    {
        $r = $this->score('Selamat! Nomor Anda menang undian Rp50.000.000. Klik bit.ly/xxxx dan kirim kode OTP hari ini juga agar tidak hangus.');

        $this->assertSame('TINGGI', $r['level']);
        $this->assertSame(['otp', 'tautan', 'desakan', 'hadiah'], $r['indicators']);
    }

    public function test_contoh_kerabat_nomor_baru_sedang(): void
    {
        $r = $this->score('Halo, ini Andi nomor baru. Bisa transfer Rp2 juta dulu? Nanti aku ganti.');

        $this->assertSame('SEDANG', $r['level']);
        $this->assertContains('kerabat', $r['indicators']);
    }

    public function test_pesan_biasa_rendah(): void
    {
        $r = $this->score('Nanti sore jadi kumpul kelompok di perpustakaan jam 4 ya.');

        $this->assertSame('RENDAH', $r['level']);
        $this->assertSame([], $r['indicators']);
    }

    public function test_aturan_kritis_minimal_sedang(): void
    {
        $r = $this->score('Tolong kirim kode OTP yang masuk ke HP kamu.');

        $this->assertGreaterThanOrEqual(0.50, $r['score']);
        $this->assertNotSame('RENDAH', $r['level']);
    }

    public function test_ambang_bisa_diubah_lewat_pengaturan(): void
    {
        Setting::put('threshold_sedang', 0.10);
        Setting::put('threshold_tinggi', 0.30);

        $r = $this->score('Klik www.promo-hemat.com untuk info');
        $this->assertSame('SEDANG', $r['level']);
    }
}
