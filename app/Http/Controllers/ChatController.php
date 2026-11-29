<?php

namespace App\Http\Controllers;

use App\Services\ConversationService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Simulator chat. Setiap tab browser dianggap satu "nomor WhatsApp"
 * (disimpan di session), lalu diproses oleh alur yang sama dengan webhook.
 */
class ChatController extends Controller
{
    public function show(Request $request)
    {
        return view('chat');
    }

    public function send(Request $request, ConversationService $conversation)
    {
        $data = $request->validate([
            'type' => 'required|in:text,image,document',
            'text' => 'nullable|string|max:4000',
            'filename' => 'nullable|string|max:200',
            'button' => 'nullable|string|max:20',
        ]);

        $sender = $request->session()->get('sim_phone') ?? tap('sim-'.Str::uuid(), fn ($id) => $request->session()->put('sim_phone', $id));

        return response()->json(['replies' => $conversation->handle($sender, $data, 'simulator')]);
    }

    /** Mulai sebagai "nomor baru" (untuk mencoba alur persetujuan lagi). */
    public function reset(Request $request)
    {
        $request->session()->forget('sim_phone');

        return response()->json(['ok' => true]);
    }
}
