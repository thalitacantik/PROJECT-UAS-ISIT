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

        $this->assertSame('HIGH', $r['level']);
        $this->assertSame(['otp', 'link', 'urgency', 'prize'], $r['indicators']);
    }

    public function test_contoh_kerabat_nomor_baru_sedang(): void
    {
        $r = $this->score('Halo, ini Andi nomor baru. Bisa transfer Rp2 juta dulu? Nanti aku ganti.');

        $this->assertSame('MEDIUM', $r['level']);
        $this->assertContains('relative', $r['indicators']);
    }

    public function test_contoh_bahasa_inggris(): void
    {
        $prize = $this->score('Congratulations! Your number has won £5,000 in our prize draw. Click bit.ly/xxxx and reply with your OTP today or the prize expires.');
        $this->assertSame('HIGH', $prize['level']);
        $this->assertSame(['otp', 'link', 'urgency', 'prize'], $prize['indicators']);

        $relative = $this->score("Hi Mum, it's me. This is my new number. Can you transfer £200 today? I'll pay you back.");
        $this->assertContains('relative', $relative['indicators']);
        $this->assertNotSame('LOW', $relative['level']);

        $normal = $this->score("Are we still meeting at the library at 4 this afternoon? Don't forget your laptop.");
        $this->assertSame('LOW', $normal['level']);
    }

    public function test_pesan_biasa_rendah(): void
    {
        $r = $this->score('Nanti sore jadi kumpul kelompok di perpustakaan jam 4 ya.');

        $this->assertSame('LOW', $r['level']);
        $this->assertSame([], $r['indicators']);
    }

    public function test_aturan_kritis_minimal_sedang(): void
    {
        $r = $this->score('Tolong kirim kode OTP yang masuk ke HP kamu.');

        $this->assertGreaterThanOrEqual(0.50, $r['score']);
        $this->assertNotSame('LOW', $r['level']);
    }

    public function test_model_aktif_secara_bawaan(): void
    {
        $r = $this->score('WINNER!! You have won a free prize. Call now to claim');

        $this->assertNotNull($r['model_p']);
        $this->assertSame('v0.2', $r['model_version']);
        $this->assertSame('HIGH', $r['level']);
    }

    public function test_rumus_murni_bila_rule_floor_dimatikan(): void
    {
        config(['sewa.rule_floor' => false]);
        $r = $this->score('Halo, ini Andi nomor baru. Bisa transfer Rp2 juta dulu? Nanti aku ganti.');

        $expected = round(0.8 * $r['model_p'] + 0.2 * $r['rule_score'], 4);
        $this->assertEqualsWithDelta($expected, $r['score'], 0.0002);
    }

    public function test_model_bisa_dimatikan_lewat_pengaturan(): void
    {
        Setting::put('use_model', false);
        $r = $this->score('WINNER!! You have won a free prize. Call now to claim');

        $this->assertNull($r['model_p']);
        $this->assertSame('v0.1', $r['model_version']);
    }

    public function test_ambang_bisa_diubah_lewat_pengaturan(): void
    {
        Setting::put('use_model', false); // uji ambang dengan skor aturan saja
        Setting::put('threshold_medium', 0.10);
        Setting::put('threshold_high', 0.30);

        $r = $this->score('Klik www.promo-hemat.com untuk info');
        $this->assertSame('MEDIUM', $r['level']);
    }
}
