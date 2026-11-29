<?php

namespace Tests\Unit;

use App\Services\MessageMasker;
use PHPUnit\Framework\TestCase;

class MessageMaskerTest extends TestCase
{
    public function test_menyamarkan_nomor_email_dan_rekening(): void
    {
        $out = (new MessageMasker)->mask('Hubungi 0812-3456-7890 atau budi@mail.com, transfer ke 1234567890123');

        $this->assertStringNotContainsString('0812', $out);
        $this->assertStringNotContainsString('budi@mail.com', $out);
        $this->assertStringNotContainsString('1234567890123', $out);
        $this->assertStringContainsString('tokennomor', $out);
        $this->assertStringContainsString('tokenemail', $out);
        $this->assertStringContainsString('tokenrekening', $out);
    }
}
