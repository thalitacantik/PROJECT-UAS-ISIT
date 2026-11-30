<?php

namespace App\Services;

use App\Models\AnalysisLog;
use App\Models\ChatUser;
use App\Models\DeletionLog;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Alur percakapan SEWA (laporan Gambar 2 dan Frame 3-5 Figma).
 * Dipakai oleh simulator /chat dan oleh webhook WhatsApp.
 *
 * Masukan:  ['type' => text|image|document, 'text' => ..., 'filename' => ..., 'button' => ...]
 * Keluaran: daftar balasan [['text' => ..., 'buttons' => [...], 'link' => [...]]]
 *
 * Isi pesan hanya ada di memori selama fungsi ini berjalan dan tidak pernah disimpan.
 */
class ConversationService
{
    public const BTN_AGREE = 'setuju';
    public const BTN_DECLINE = 'tolak';
    public const BTN_ANOTHER = 'lain';

    public function __construct(
        private RiskScorer $scorer,
        private UserHasher $hasher,
    ) {}

    public function handle(string $senderId, array $msg, string $channel = 'simulator'): array
    {
        $started = microtime(true);
        $hash = $this->hasher->hash($senderId);
        $text = trim((string) ($msg['text'] ?? ''));
        $command = mb_strtoupper($text);
        $button = $msg['button'] ?? null;

        // 1. Pembatasan laju per ID tersamar
        $key = 'sewa-chat:'.$hash;
        if (RateLimiter::tooManyAttempts($key, config('sewa.rate_limit.max'))) {
            return [$this->reply('You have sent a lot of messages in a short time. Please try again in a few minutes.')];
        }
        RateLimiter::hit($key, config('sewa.rate_limit.seconds'));

        // 2. Perintah yang selalu tersedia
        // DELETE/HELP (bahasa Inggris), HAPUS/BANTUAN tetap diterima
        if (in_array($command, ['DELETE', 'HAPUS'], true)) {
            return [$this->deleteUser($hash)];
        }
        if (in_array($command, ['HELP', 'BANTUAN'], true)) {
            return [$this->help()];
        }

        $user = ChatUser::find($hash);

        // 3. Belum setuju: pesan TIDAK diproses
        if (! $user?->consented_at) {
            if ($button === self::BTN_AGREE || $command === 'YES, I AGREE') {
                ChatUser::updateOrCreate(['id_hash' => $hash], ['consented_at' => now()]);

                return [$this->reply('Thank you. Now forward one message you would like me to check.')];
            }
            if ($button === self::BTN_DECLINE || $command === 'NOT NOW') {
                return [$this->reply("No problem. Your messages will not be processed.\n\nIf you change your mind, send any message and I will ask for your consent again.")];
            }

            return $this->welcome();
        }

        // 4. Bukan teks
        if (($msg['type'] ?? 'text') === 'image') {
            return [$this->reply('SEWA can only read text for now. Please copy the message text from the screenshot and send it here.')];
        }
        if (($msg['type'] ?? 'text') === 'document') {
            $name = mb_strtolower((string) ($msg['filename'] ?? ''));
            if (str_ends_with($name, '.apk')) {
                $this->log($hash, ['score' => 1.0, 'level' => 'HIGH', 'indicators' => ['apk'], 'model_version' => 'v0.1'], $started, $channel);

                return [$this->reply("*Warning: .apk file*\nI did not open this file. Apps from outside the official store are often used to steal data. Do not install it, and delete the file.\n\nIf it came with a text message, copy and send that text so I can check it.")];
            }

            return [$this->reply('SEWA does not open files. If it came with a text message, copy and send that text here.')];
        }

        if ($button === self::BTN_ANOTHER) {
            return [$this->reply('Go ahead and forward the next message you would like me to check.')];
        }
        if ($text === '') {
            return [$this->reply('That message is empty. Forward or paste the message you would like me to check.')];
        }

        // 5. Analisis: samarkan -> nilai -> balas. Isi pesan tidak disimpan.
        $result = $this->scorer->score($text);
        unset($text, $msg);
        $this->log($hash, $result, $started, $channel);

        return [
            $this->reply('Checking...'),
            $this->formatResult($result),
        ];
    }

    public function formatResult(array $r): array
    {
        $lines = ['*Risk level: '.$r['level'].'*'];
        if ($r['reasons']) {
            $lines[] = '';
            $lines[] = '*What to watch out for*';
            foreach ($r['reasons'] as $reason) {
                $lines[] = '• '.$reason;
            }
        } else {
            $lines[] = '';
            $lines[] = 'No common scam patterns were found in this message.';
        }
        $lines[] = '';
        $lines[] = '*Advice*';
        $lines[] = $r['advice'];
        $lines[] = '';
        $lines[] = '_This is an automated estimate and may be wrong. The final decision is yours._';

        return $this->reply(implode("\n", $lines), [['id' => self::BTN_ANOTHER, 'label' => 'Check another message']]);
    }

    private function welcome(): array
    {
        return [
            $this->reply(
                "Hi, I'm *SEWA*. Forward me a suspicious message and I will assess its risk.\n\n"
                ."Before we start, please read this:\n"
                ."• Message content is only processed temporarily and is never stored.\n"
                ."• Phone numbers, emails, and account numbers are masked.\n"
                ."• Send *DELETE* at any time to erase your data.\n"
                .'• Results are estimates and may be wrong.',
                [],
                ['label' => 'Read more', 'url' => route('privacy')]
            ),
            $this->reply('Do you agree to use SEWA under these terms?', [
                ['id' => self::BTN_AGREE, 'label' => 'Yes, I agree'],
                ['id' => self::BTN_DECLINE, 'label' => 'Not now'],
            ]),
        ];
    }

    private function help(): array
    {
        return $this->reply(
            "*SEWA help*\n"
            ."• Forward a suspicious text message to have it assessed.\n"
            ."• *DELETE*: erase your data and reset your consent.\n"
            ."• *HELP*: show this message.\n\n"
            .'Questions about your personal data? Contact the SEWA data officer at the email on the privacy page.',
            [],
            ['label' => 'Privacy page', 'url' => route('privacy')]
        );
    }

    private function deleteUser(string $hash): array
    {
        ChatUser::where('id_hash', $hash)->delete();
        AnalysisLog::where('user_hash', $hash)->update(['user_hash' => null]);
        DeletionLog::create(['deleted_at' => now()]);
        RateLimiter::clear('sewa-chat:'.$hash);

        return $this->reply('Your data has been deleted. If you want to use SEWA again, you will be asked for your consent again.');
    }

    private function log(string $hash, array $r, float $started, string $channel): void
    {
        AnalysisLog::create([
            'user_hash' => $hash,
            'level' => $r['level'],
            'score' => $r['score'],
            'indicators' => $r['indicators'],
            'model_version' => $r['model_version'],
            'response_ms' => (int) round((microtime(true) - $started) * 1000),
            'channel' => $channel,
        ]);
    }

    private function reply(string $text, array $buttons = [], ?array $link = null): array
    {
        return array_filter(['text' => $text, 'buttons' => $buttons, 'link' => $link], fn ($v) => $v !== null);
    }
}
