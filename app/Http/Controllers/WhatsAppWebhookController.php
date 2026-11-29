<?php

namespace App\Http\Controllers;

use App\Services\ConversationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Titik integrasi WhatsApp Cloud API.
 *
 * Saat dijalankan lokal, route ini tidak dipakai (gunakan /chat). Untuk WhatsApp
 * sungguhan perlu: akun Meta Business, nomor uji, WHATSAPP_VERIFY_TOKEN dan
 * WHATSAPP_APP_SECRET di .env, serta alamat publik (mis. ngrok) ke /webhook/whatsapp.
 * Mengirim balasan memakai Graph API belum diaktifkan; balasan dicatat di log.
 */
class WhatsAppWebhookController extends Controller
{
    /** Verifikasi saat mendaftarkan webhook di Meta Developer. */
    public function verify(Request $request)
    {
        $token = config('sewa.whatsapp.verify_token');
        if ($token && $request->query('hub_mode') === 'subscribe' && hash_equals($token, (string) $request->query('hub_verify_token'))) {
            return response($request->query('hub_challenge'), 200);
        }

        return response('Forbidden', 403);
    }

    public function receive(Request $request, ConversationService $conversation)
    {
        // Verifikasi tanda tangan X-Hub-Signature-256
        $secret = config('sewa.whatsapp.app_secret');
        if (! $secret) {
            return response('Webhook belum dikonfigurasi', 503);
        }
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);
        if (! hash_equals($expected, (string) $request->header('X-Hub-Signature-256'))) {
            return response('Tanda tangan tidak valid', 401);
        }

        foreach ($request->input('entry', []) as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                foreach ($change['value']['messages'] ?? [] as $m) {
                    $msg = match ($m['type'] ?? '') {
                        'text' => ['type' => 'text', 'text' => $m['text']['body'] ?? ''],
                        'interactive' => ['type' => 'text', 'button' => $m['interactive']['button_reply']['id'] ?? null],
                        'image' => ['type' => 'image'],
                        'document' => ['type' => 'document', 'filename' => $m['document']['filename'] ?? ''],
                        default => ['type' => 'image'],
                    };
                    $replies = $conversation->handle((string) $m['from'], $msg, 'whatsapp');
                    // TODO: kirim $replies lewat Graph API /{phone-number-id}/messages
                    Log::info('Balasan SEWA siap dikirim', ['jumlah' => count($replies)]);
                }
            }
        }

        return response()->json(['status' => 'ok']);
    }
}
