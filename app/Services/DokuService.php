<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class DokuService
{
    public function baseUrl(): string
    {
        return rtrim((string) config('services.doku.base_url', 'https://api.doku.com'), '/');
    }

    public function clientId(): string
    {
        return trim((string) config('services.doku.client_id', ''));
    }

    public function secretKey(): string
    {
        return trim((string) config('services.doku.secret_key', ''));
    }

    public function dueMinutes(): int
    {
        return max(5, (int) config('services.doku.due_minutes', 60));
    }

    public function isConfigured(): bool
    {
        return $this->clientId() !== '' && $this->secretKey() !== '';
    }

    public function generateInvoiceNumber(Payment $payment): string
    {
        return sprintf(
            'KOS-%d-%s%02d',
            $payment->id,
            now()->format('YmdHis'),
            random_int(10, 99)
        );
    }

    public function extractPaymentIdFromInvoice(?string $invoiceNumber): ?int
    {
        if (! $invoiceNumber) {
            return null;
        }

        if (preg_match('/^KOS-(\d+)-[A-Z0-9-]+$/i', trim($invoiceNumber), $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    /**
     * Membuat sesi pembayaran DOKU Checkout (/checkout/v1/payment).
     *
     * @return array{invoice_number: string, payment_url: string, expired_at: ?Carbon, raw: array<string, mixed>}
     */
    public function createCheckout(
        Payment $payment,
        string $callbackUrl,
        ?string $cancelUrl = null,
        ?string $invoiceNumber = null
    ): array {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Kredensial DOKU belum dikonfigurasi.');
        }

        $payment->loadMissing(['user', 'tenancy.room']);

        $invoiceNumber = $invoiceNumber ?: $this->generateInvoiceNumber($payment);
        $amount = (int) round((float) $payment->amount);
        $dueMinutes = $this->dueMinutes();
        $target = '/checkout/v1/payment';
        $requestId = (string) Str::uuid();
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');

        $orderPayload = [
            'amount' => $amount,
            'invoice_number' => $invoiceNumber,
            'currency' => 'IDR',
            'callback_url' => $callbackUrl,
        ];

        if ($cancelUrl) {
            $orderPayload['callback_url_cancel'] = $cancelUrl;
        }

        $roomCode = $payment->tenancy?->room?->code ?? 'Kos';
        $orderPayload['line_items'] = [
            [
                'id' => 'SEWA-'.$payment->period,
                'name' => substr('Sewa Kamar '.$roomCode.' Periode '.$payment->periodLabel(), 0, 100),
                'price' => $amount,
                'quantity' => 1,
            ],
        ];

        $customerPayload = [
            'id' => 'USR-'.$payment->user_id,
            'name' => substr((string) ($payment->user?->name ?: 'Penghuni Kos Grahayana'), 0, 100),
            'email' => (string) ($payment->user?->email ?: config('kos.email', 'admin@kosgrahayana.my.id')),
        ];

        $cleanPhone = preg_replace('/[^0-9]/', '', (string) ($payment->user?->phone ?? ''));
        if ($cleanPhone !== '') {
            $customerPayload['phone'] = $cleanPhone;
        }

        $payload = [
            'order' => $orderPayload,
            'payment' => [
                'payment_due_date' => $dueMinutes,
            ],
            'customer' => $customerPayload,
        ];

        $jsonBody = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $signature = $this->generatePostSignature($requestId, $timestamp, $target, $jsonBody);

        $response = Http::timeout(20)
            ->withHeaders([
                'Client-Id' => $this->clientId(),
                'Request-Id' => $requestId,
                'Request-Timestamp' => $timestamp,
                'Signature' => $signature,
            ])
            ->withBody($jsonBody, 'application/json')
            ->post($this->baseUrl().$target);

        if ($response->failed()) {
            throw new RuntimeException('DOKU Checkout gagal (HTTP '.$response->status().'): '.$response->body());
        }

        $data = $response->json() ?? [];
        $paymentUrl = data_get($data, 'response.payment.url') ?? data_get($data, 'payment.url');

        if (! is_string($paymentUrl) || $paymentUrl === '') {
            throw new RuntimeException('URL pembayaran DOKU tidak ditemukan pada respons API.');
        }

        $expiredRaw = data_get($data, 'response.payment.expired_date') ?? data_get($data, 'payment.expired_date');
        $expiredAt = $this->parseDokuExpiredDate($expiredRaw) ?? now()->addMinutes($dueMinutes);

        return [
            'invoice_number' => $invoiceNumber,
            'payment_url' => $paymentUrl,
            'expired_at' => $expiredAt,
            'raw' => $data,
        ];
    }

    /**
     * Mengecek status transaksi langsung ke DOKU Check Status API (GET /orders/v1/status/{invoice_number}).
     *
     * @return array<string, mixed>
     */
    public function fetchOrderStatus(string $invoiceNumber): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Kredensial DOKU belum dikonfigurasi.');
        }

        $target = '/orders/v1/status/'.rawurlencode(trim($invoiceNumber));
        $requestId = (string) Str::uuid();
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');
        $signature = $this->generateGetSignature($requestId, $timestamp, $target);

        $response = Http::timeout(15)
            ->withHeaders([
                'Client-Id' => $this->clientId(),
                'Request-Id' => $requestId,
                'Request-Timestamp' => $timestamp,
                'Signature' => $signature,
            ])
            ->get($this->baseUrl().$target);

        if ($response->failed()) {
            throw new RuntimeException('Gagal mengecek status DOKU (HTTP '.$response->status().'): '.$response->body());
        }

        return $response->json() ?? [];
    }

    public function generatePostSignature(
        string $requestId,
        string $timestamp,
        string $requestTarget,
        string $rawBody
    ): string {
        $digest = base64_encode(hash('sha256', $rawBody, true));

        $componentString = "Client-Id:{$this->clientId()}\n"
            ."Request-Id:{$requestId}\n"
            ."Request-Timestamp:{$timestamp}\n"
            ."Request-Target:{$requestTarget}\n"
            ."Digest:{$digest}";

        return 'HMACSHA256='.base64_encode(
            hash_hmac('sha256', $componentString, $this->secretKey(), true)
        );
    }

    public function generateGetSignature(
        string $requestId,
        string $timestamp,
        string $requestTarget
    ): string {
        $componentString = "Client-Id:{$this->clientId()}\n"
            ."Request-Id:{$requestId}\n"
            ."Request-Timestamp:{$timestamp}\n"
            ."Request-Target:{$requestTarget}";

        return 'HMACSHA256='.base64_encode(
            hash_hmac('sha256', $componentString, $this->secretKey(), true)
        );
    }

    public function verifyNotificationSignature(
        ?string $clientId,
        ?string $requestId,
        ?string $requestTimestamp,
        ?string $incomingSignature,
        string $rawBody,
        string $requestTarget = '/api/doku/notification'
    ): bool {
        if (! $this->isConfigured()) {
            return false;
        }

        if (! $clientId || ! $requestId || ! $requestTimestamp || ! $incomingSignature) {
            return false;
        }

        if (! hash_equals($this->clientId(), trim($clientId))) {
            return false;
        }

        $expectedSignature = $this->generatePostSignature(
            requestId: trim($requestId),
            timestamp: trim($requestTimestamp),
            requestTarget: $requestTarget,
            rawBody: $rawBody
        );

        return hash_equals($expectedSignature, trim($incomingSignature));
    }

    private function parseDokuExpiredDate(mixed $expiredRaw): ?Carbon
    {
        if (! is_string($expiredRaw) || ! preg_match('/^\d{14}$/', $expiredRaw)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('YmdHis', $expiredRaw, 'Asia/Jakarta');
        } catch (\Throwable) {
            return null;
        }
    }
}
