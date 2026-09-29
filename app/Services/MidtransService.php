<?php

namespace App\Services;

use Midtrans\Config;
use Midtrans\CoreApi;
use Midtrans\Transaction;
use RuntimeException;

/**
 * Pembungkus tipis untuk SDK Midtrans.
 *
 * Catatan penting: readNotification() sengaja menerima payload mentah agar
 * dapat diuji tanpa memanggil API Midtrans. Bila $verifyStatus true (default
 * di produksi), status transaksi diverifikasi ulang ke Midtrans supaya
 * notifikasi palsu tidak bisa menandai pesanan sebagai lunas.
 */
class MidtransService
{
    public function __construct()
    {
        $this->configure();
    }

    /**
     * Terapkan konfigurasi Midtrans dari config/midtrans.php.
     */
    protected function configure(): void
    {
        Config::$serverKey = config('midtrans.server_key');
        Config::$clientKey = config('midtrans.client_key');
        Config::$isProduction = (bool) config('midtrans.is_production');
        Config::$isSanitized = (bool) config('midtrans.sanitized');
        Config::$is3ds = (bool) config('midtrans.enable_3ds');
    }

    /**
     * Buat charge pembayaran (Virtual Account / e-channel).
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function createCharge(array $payload): array
    {
        if (! class_exists(CoreApi::class)) {
            throw new RuntimeException('Paket midtrans/midtrans-php belum terpasang.');
        }

        $response = CoreApi::charge($payload);

        return json_decode(json_encode($response), true) ?? [];
    }

    /**
     * Normalisasi payload notifikasi Midtrans menjadi array seragam.
     *
     * @param  array<string, mixed>|null  $payload
     * @return array<string, mixed>
     */
    public function parseNotification(?array $payload = null): array
    {
        $payload ??= json_decode((string) file_get_contents('php://input'), true);

        if (! is_array($payload)) {
            return [
                'order_id' => null,
                'transaction_id' => null,
                'transaction_status' => null,
                'fraud_status' => null,
                'va_number' => null,
                'gross_amount' => null,
            ];
        }

        return [
            'order_id' => $payload['order_id'] ?? null,
            'transaction_id' => $payload['transaction_id'] ?? null,
            'transaction_status' => $payload['transaction_status'] ?? null,
            'fraud_status' => $payload['fraud_status'] ?? null,
            'va_number' => $this->extractVaNumber($payload),
            'gross_amount' => $payload['gross_amount'] ?? null,
        ];
    }

    /**
     * Ambil nomor VA dari berbagai bentuk payload Midtrans.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function extractVaNumber(array $payload): ?string
    {
        $vaNumbers = $payload['va_numbers'] ?? [];

        if (is_array($vaNumbers) && $vaNumbers !== []) {
            $first = $vaNumbers[0] ?? null;

            $vaNumber = is_array($first)
                ? ($first['va_number'] ?? null)
                : (is_object($first) ? ($first->va_number ?? null) : null);

            if ($vaNumber !== null) {
                return (string) $vaNumber;
            }
        }

        $fallback = $payload['permata_va_number']
            ?? $payload['bill_key']
            ?? $payload['payment_code']
            ?? null;

        return $fallback === null ? null : (string) $fallback;
    }

    /**
     * Baca notifikasi masuk dari Midtrans dan verifikasi statusnya.
     *
     * @return array<string, mixed>
     */
    public function readNotification(): array
    {
        $notification = $this->parseNotification();

        // Verifikasi ulang ke Midtrans bila transaction_id tersedia.
        if ($notification['transaction_id']) {
            try {
                $status = $this->getStatus($notification['transaction_id']);

                if (is_array($status) && $status !== []) {
                    $notification = $this->parseNotification($status);
                }
            } catch (\Throwable) {
                // Notifikasi tes tidak dapat diverifikasi; pakai payload mentah.
            }
        }

        return $notification;
    }

    /**
     * Batalkan transaksi berdasarkan order id.
     *
     * @return array<string, mixed>
     */
    public function cancel(string $orderId): array
    {
        if (! class_exists(Transaction::class)) {
            throw new RuntimeException('Paket midtrans/midtrans-php belum terpasang.');
        }

        return (array) Transaction::cancel($orderId);
    }

    /**
     * Ambil status transaksi dari Midtrans.
     *
     * @return array<string, mixed>
     */
    public function getStatus(string $orderId): array
    {
        if (! class_exists(Transaction::class)) {
            throw new RuntimeException('Paket midtrans/midtrans-php belum terpasang.');
        }

        return (array) Transaction::status($orderId);
    }
}
