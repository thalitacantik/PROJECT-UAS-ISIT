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
        return $this->postJson('/chat/send', $payload)->assertOk()->json('replies');
    }

    public function test_alur_persetujuan_analisis_dan_hapus(): void
    {
        // Belum setuju: pesan tidak diproses, muncul pemberitahuan privasi
        $r = $this->send(['type' => 'text', 'text' => 'Halo']);
        $this->assertStringContainsString('Do you agree to use SEWA', $r[1]['text']);
        $this->assertSame(0, AnalysisLog::count());

        // Setuju
        $r = $this->send(['type' => 'text', 'text' => 'Yes, I agree', 'button' => 'setuju']);
        $this->assertStringContainsString('Thank you', $r[0]['text']);
        $this->assertSame(1, ChatUser::count());

        // Analisis: isi pesan tidak tersimpan, hanya metadata
        $secret = 'Send your OTP code right now to bit.ly/abc';
        $r = $this->send(['type' => 'text', 'text' => $secret]);
        $this->assertStringContainsString('Risk level: HIGH', $r[1]['text']);
        $this->assertSame(1, AnalysisLog::count());
        $this->assertStringNotContainsString('bit.ly', json_encode(AnalysisLog::first()->toArray()));

        // .apk dan tangkapan layar
        $this->assertStringContainsString('.apk file', $this->send(['type' => 'document', 'filename' => 'resi.apk'])[0]['text']);
        $this->assertStringContainsString('can only read text', $this->send(['type' => 'image'])[0]['text']);

        // HAPUS: data pengguna hilang, log tidak lagi terkait ID
        $r = $this->send(['type' => 'text', 'text' => 'DELETE']);
        $this->assertStringContainsString('has been deleted', $r[0]['text']);
        $this->assertSame(0, ChatUser::count());
        $this->assertNull(AnalysisLog::first()->user_hash);
    }

    public function test_perintah_bahasa_indonesia_tetap_diterima(): void
    {
        $this->send(['type' => 'text', 'text' => 'Hi']);
        $this->send(['type' => 'text', 'text' => 'Yes, I agree', 'button' => 'setuju']);
        $this->assertStringContainsString('SEWA help', $this->send(['type' => 'text', 'text' => 'BANTUAN'])[0]['text']);
        $this->assertStringContainsString('has been deleted', $this->send(['type' => 'text', 'text' => 'HAPUS'])[0]['text']);
    }

    public function test_tidak_sekarang(): void
    {
        $this->send(['type' => 'text', 'text' => 'Halo']);
        $r = $this->send(['type' => 'text', 'text' => 'Not now', 'button' => 'tolak']);
        $this->assertStringContainsString('will not be processed', $r[0]['text']);
    }

    public function test_pembatasan_laju(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->send(['type' => 'text', 'text' => 'Halo']);
        }
        $r = $this->send(['type' => 'text', 'text' => 'Halo']);
        $this->assertStringContainsString('a lot of messages', $r[0]['text']);
    }

    public function test_dashboard_butuh_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_dashboard_tampil_setelah_login(): void
    {
        $this->seed();
        $user = \App\Models\User::first();
        $this->actingAs($user)->get('/admin')->assertOk()->assertSee('Messages analysed');
        $this->actingAs($user)->post('/admin/config', ['threshold_medium' => 0.4, 'threshold_high' => 0.3, 'model_weight' => 0.8])
            ->assertSessionHasErrors('threshold_high');
        $this->actingAs($user)->post('/admin/config', ['threshold_medium' => 0.4, 'threshold_high' => 0.75, 'model_weight' => 0.8, 'use_model' => '1'])
            ->assertRedirect();
        $this->assertSame(2, \App\Models\ConfigChange::count());
    }

    public function test_halaman_publik_tampil(): void
    {
        $this->get('/')->assertOk()->assertSee('Not sure about this message?');
        $this->get('/privacy')->assertOk()->assertSee('Our five design promises');
        $this->get('/privasi')->assertRedirect('/privacy');
        $this->get('/chat')->assertOk();
    }
}
