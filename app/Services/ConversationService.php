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
            return [$this->reply('Anda mengirim banyak pesan dalam waktu singkat. Coba lagi dalam beberapa menit.')];
        }
        RateLimiter::hit($key, config('sewa.rate_limit.seconds'));

        // 2. Perintah yang selalu tersedia
        if ($command === 'HAPUS') {
            return [$this->deleteUser($hash)];
        }
        if ($command === 'BANTUAN') {
            return [$this->help()];
        }

        $user = ChatUser::find($hash);

        // 3. Belum setuju: pesan TIDAK diproses
        if (! $user?->consented_at) {
            if ($button === self::BTN_AGREE || $command === 'YA, SAYA SETUJU') {
                ChatUser::updateOrCreate(['id_hash' => $hash], ['consented_at' => now()]);

                return [$this->reply('Terima kasih. Sekarang teruskan satu pesan yang ingin Anda periksa.')];
            }
            if ($button === self::BTN_DECLINE || $command === 'TIDAK SEKARANG') {
                return [$this->reply("Baik, tidak apa-apa. Pesan Anda tidak akan diproses.\n\nJika berubah pikiran, kirim pesan apa saja dan saya akan menanyakan persetujuan lagi.")];
            }

            return $this->welcome();
        }

        // 4. Bukan teks
        if (($msg['type'] ?? 'text') === 'image') {
            return [$this->reply('SEWA baru bisa membaca teks. Mohon salin isi pesan dari tangkapan layar, lalu kirim ke sini.')];
        }
        if (($msg['type'] ?? 'text') === 'document') {
            $name = mb_strtolower((string) ($msg['filename'] ?? ''));
            if (str_ends_with($name, '.apk')) {
                $this->log($hash, ['score' => 1.0, 'level' => 'TINGGI', 'indicators' => ['apk'], 'model_version' => 'v0.1'], $started, $channel);

                return [$this->reply("*Peringatan: berkas .apk*\nSaya tidak membuka berkas ini. Aplikasi dari luar toko resmi sering dipakai untuk mencuri data. Jangan pasang, dan hapus berkas tersebut.\n\nJika ada teks pesan yang menyertainya, salin dan kirim agar bisa saya nilai.")];
            }

            return [$this->reply('SEWA tidak membuka berkas. Jika ada teks pesan yang menyertainya, salin dan kirim ke sini.')];
        }

        if ($button === self::BTN_ANOTHER) {
            return [$this->reply('Silakan teruskan pesan berikutnya yang ingin Anda periksa.')];
        }
        if ($text === '') {
            return [$this->reply('Pesan kosong. Teruskan atau tempel pesan yang ingin Anda periksa.')];
        }

        // 5. Analisis: samarkan -> nilai -> balas. Isi pesan tidak disimpan.
        $result = $this->scorer->score($text);
        unset($text, $msg);
        $this->log($hash, $result, $started, $channel);

        return [
            $this->reply('Sedang memeriksa...'),
            $this->formatResult($result),
        ];
    }

    public function formatResult(array $r): array
    {
        $lines = ['*Tingkat risiko: '.$r['level'].'*'];
        if ($r['reasons']) {
            $lines[] = '';
            $lines[] = '*Yang perlu diwaspadai*';
            foreach ($r['reasons'] as $reason) {
                $lines[] = '• '.$reason;
            }
        } else {
            $lines[] = '';
            $lines[] = 'Tidak ditemukan pola penipuan yang umum pada pesan ini.';
        }
        $lines[] = '';
        $lines[] = '*Saran*';
        $lines[] = $r['advice'];
        $lines[] = '';
        $lines[] = '_Hasil berupa perkiraan otomatis dan dapat keliru. Keputusan akhir ada pada Anda._';

        return $this->reply(implode("\n", $lines), [['id' => self::BTN_ANOTHER, 'label' => 'Periksa pesan lain']]);
    }

    private function welcome(): array
    {
        return [
            $this->reply(
                "Halo, saya *SEWA*. Teruskan pesan yang mencurigakan, nanti saya nilai risikonya.\n\n"
                ."Sebelum mulai, mohon baca ini:\n"
                ."• Isi pesan hanya diproses sementara dan tidak disimpan.\n"
                ."• Nomor, email, dan rekening disamarkan.\n"
                ."• Kirim *HAPUS* kapan saja untuk menghapus data Anda.\n"
                .'• Hasil berupa perkiraan dan dapat keliru.',
                [],
                ['label' => 'Baca selengkapnya', 'url' => route('privasi')]
            ),
            $this->reply('Setuju memakai SEWA dengan ketentuan di atas?', [
                ['id' => self::BTN_AGREE, 'label' => 'Ya, saya setuju'],
                ['id' => self::BTN_DECLINE, 'label' => 'Tidak sekarang'],
            ]),
        ];
    }

    private function help(): array
    {
        return $this->reply(
            "*Bantuan SEWA*\n"
            ."• Teruskan pesan teks yang mencurigakan untuk dinilai.\n"
            ."• *HAPUS*: hapus data Anda dan ulangi persetujuan.\n"
            ."• *BANTUAN*: tampilkan pesan ini.\n\n"
            .'Pertanyaan tentang data pribadi? Hubungi penanggung jawab data SEWA lewat email yang tertera di halaman privasi.',
            [],
            ['label' => 'Halaman privasi', 'url' => route('privasi')]
        );
    }

    private function deleteUser(string $hash): array
    {
        ChatUser::where('id_hash', $hash)->delete();
        AnalysisLog::where('user_hash', $hash)->update(['user_hash' => null]);
        DeletionLog::create(['deleted_at' => now()]);
        RateLimiter::clear('sewa-chat:'.$hash);

        return $this->reply('Data Anda sudah dihapus. Jika ingin memakai SEWA lagi, Anda akan diminta setuju kembali.');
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
