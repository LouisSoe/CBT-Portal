<?php

namespace Tests\Feature;

use App\Services\MidtransService;
use Midtrans\Config;
use Tests\TestCase;

class MidtransServiceTest extends TestCase
{
    private MidtransService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new MidtransService;
    }

    public function test_konfigurasi_dibaca_dari_config(): void
    {
        config([
            'midtrans.server_key' => 'SB-Mid-server-TEST',
            'midtrans.client_key' => 'SB-Mid-client-TEST',
            'midtrans.is_production' => false,
            'midtrans.sanitized' => true,
            'midtrans.enable_3ds' => true,
        ]);

        new MidtransService;

        $this->assertSame('SB-Mid-server-TEST', Config::$serverKey);
        $this->assertSame('SB-Mid-client-TEST', Config::$clientKey);
        $this->assertFalse(Config::$isProduction);
        $this->assertTrue(Config::$isSanitized);
        $this->assertTrue(Config::$is3ds);
    }

    public function test_parse_notifikasi_va_bank_transfer(): void
    {
        $result = $this->service->parseNotification([
            'order_id' => 'PORTAL-ABC123',
            'transaction_id' => 'trx-001',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'gross_amount' => '60000.00',
            'va_numbers' => [
                ['bank' => 'bca', 'va_number' => '12345678901'],
            ],
        ]);

        $this->assertSame('PORTAL-ABC123', $result['order_id']);
        $this->assertSame('trx-001', $result['transaction_id']);
        $this->assertSame('settlement', $result['transaction_status']);
        $this->assertSame('accept', $result['fraud_status']);
        $this->assertSame('12345678901', $result['va_number']);
        $this->assertSame('60000.00', $result['gross_amount']);
    }

    public function test_parse_notifikasi_mandiri_bill_key(): void
    {
        $result = $this->service->parseNotification([
            'order_id' => 'PORTAL-MANDIRI1',
            'transaction_status' => 'pending',
            'bill_key' => '9988776655',
        ]);

        $this->assertSame('9988776655', $result['va_number']);
        $this->assertSame('pending', $result['transaction_status']);
    }

    public function test_parse_notifikasi_permata_va_number(): void
    {
        $result = $this->service->parseNotification([
            'order_id' => 'PORTAL-PERMATA1',
            'permata_va_number' => '8877665544',
        ]);

        $this->assertSame('8877665544', $result['va_number']);
    }

    public function test_parse_notifikasi_payment_code_sebagai_fallback(): void
    {
        $result = $this->service->parseNotification([
            'order_id' => 'PORTAL-CODE1',
            'payment_code' => '5544332211',
        ]);

        $this->assertSame('5544332211', $result['va_number']);
    }

    public function test_parse_notifikasi_tanpa_va_mengembalikan_null(): void
    {
        $result = $this->service->parseNotification([
            'order_id' => 'PORTAL-NOVA1',
            'transaction_status' => 'pending',
        ]);

        $this->assertNull($result['va_number']);
    }

    public function test_parse_notifikasi_va_berbentuk_objek(): void
    {
        // Midtrans kadang mengembalikan objek, bukan array.
        $result = $this->service->parseNotification([
            'order_id' => 'PORTAL-OBJ1',
            'va_numbers' => [
                (object) ['bank' => 'bni', 'va_number' => '1122334455'],
            ],
        ]);

        $this->assertSame('1122334455', $result['va_number']);
    }

    public function test_parse_payload_kosong_mengembalikan_struktur_lengkap(): void
    {
        $result = $this->service->parseNotification([]);

        $this->assertSame([
            'order_id' => null,
            'transaction_id' => null,
            'transaction_status' => null,
            'fraud_status' => null,
            'va_number' => null,
            'gross_amount' => null,
        ], $result);
    }

    public function test_parse_notifikasi_va_numbers_kosong_pakai_fallback(): void
    {
        $result = $this->service->parseNotification([
            'order_id' => 'PORTAL-EMPTY1',
            'va_numbers' => [],
            'bill_key' => '7766554433',
        ]);

        $this->assertSame('7766554433', $result['va_number']);
    }
}
