<?php

namespace Tests\Feature;

use App\Models\AnalysisLog;
use App\Models\ChatUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatFlowTest extends TestCase
{
    use RefreshDatabase;

    private function send(array $payload)
    {
        return $this->postJson('/chat/kirim', $payload)->assertOk()->json('replies');
    }

    public function test_alur_persetujuan_analisis_dan_hapus(): void
    {
        // Belum setuju: pesan tidak diproses, muncul pemberitahuan privasi
        $r = $this->send(['type' => 'text', 'text' => 'Halo']);
        $this->assertStringContainsString('Setuju memakai SEWA', $r[1]['text']);
        $this->assertSame(0, AnalysisLog::count());

        // Setuju
        $r = $this->send(['type' => 'text', 'text' => 'Ya, saya setuju', 'button' => 'setuju']);
        $this->assertStringContainsString('Terima kasih', $r[0]['text']);
        $this->assertSame(1, ChatUser::count());

        // Analisis: isi pesan tidak tersimpan, hanya metadata
        $secret = 'Kirim kode OTP sekarang juga ke bit.ly/abc';
        $r = $this->send(['type' => 'text', 'text' => $secret]);
        $this->assertStringContainsString('Tingkat risiko: TINGGI', $r[1]['text']);
        $this->assertSame(1, AnalysisLog::count());
        $this->assertStringNotContainsString('bit.ly', json_encode(AnalysisLog::first()->toArray()));

        // .apk dan tangkapan layar
        $this->assertStringContainsString('berkas .apk', $this->send(['type' => 'document', 'filename' => 'resi.apk'])[0]['text']);
        $this->assertStringContainsString('baru bisa membaca teks', $this->send(['type' => 'image'])[0]['text']);

        // HAPUS: data pengguna hilang, log tidak lagi terkait ID
        $r = $this->send(['type' => 'text', 'text' => 'HAPUS']);
        $this->assertStringContainsString('sudah dihapus', $r[0]['text']);
        $this->assertSame(0, ChatUser::count());
        $this->assertNull(AnalysisLog::first()->user_hash);
    }

    public function test_tidak_sekarang(): void
    {
        $this->send(['type' => 'text', 'text' => 'Halo']);
        $r = $this->send(['type' => 'text', 'text' => 'Tidak sekarang', 'button' => 'tolak']);
        $this->assertStringContainsString('tidak akan diproses', $r[0]['text']);
    }

    public function test_pembatasan_laju(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->send(['type' => 'text', 'text' => 'Halo']);
        }
        $r = $this->send(['type' => 'text', 'text' => 'Halo']);
        $this->assertStringContainsString('banyak pesan', $r[0]['text']);
    }

    public function test_dashboard_butuh_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_dashboard_tampil_setelah_login(): void
    {
        $this->seed();
        $user = \App\Models\User::first();
        $this->actingAs($user)->get('/admin')->assertOk()->assertSee('Ringkasan hari ini');
        $this->actingAs($user)->post('/admin/konfigurasi', ['threshold_sedang' => 0.4, 'threshold_tinggi' => 0.3, 'model_weight' => 0.8])
            ->assertSessionHasErrors('threshold_tinggi');
        $this->actingAs($user)->post('/admin/konfigurasi', ['threshold_sedang' => 0.4, 'threshold_tinggi' => 0.75, 'model_weight' => 0.8, 'use_model' => '1'])
            ->assertRedirect();
        $this->assertSame(2, \App\Models\ConfigChange::count());
    }

    public function test_halaman_publik_tampil(): void
    {
        $this->get('/')->assertOk()->assertSee('Ragu sama pesan ini?');
        $this->get('/privasi')->assertOk()->assertSee('Lima janji rancangan kami');
        $this->get('/chat')->assertOk();
    }
}
