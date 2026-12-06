<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\DokuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DokuPaymentController extends Controller
{
    public function checkout(Request $request, Payment $payment, DokuService $doku): RedirectResponse
    {
        abort_unless($payment->user_id === $request->user()->id, 403);

        if ($payment->isPaid()) {
            return redirect()->route('tenant.payments')
                ->with('success', 'Tagihan periode '.$payment->periodLabel().' sudah tercatat Lunas.');
        }

        if ($payment->status === 'menunggu_verifikasi') {
            return back()->with('error', 'Bukti transfer manual untuk periode '.$payment->periodLabel()
                .' sedang diperiksa pengelola; tunggu keputusan verifikasi terlebih dahulu.');
        }

        if (! $doku->isConfigured()) {
            return back()->with('error', 'Pembayaran online DOKU belum aktif pada server. Silakan gunakan transfer manual.');
        }

        if ($payment->hasActiveGatewayLink() && ! $request->boolean('new_session')) {
            return redirect()->away((string) $payment->gateway_url);
        }

        try {
            $invoiceNumber = $doku->generateInvoiceNumber($payment);
            $callbackUrl = route('tenant.payments.doku.finish', [
                'payment' => $payment->id,
                'invoice' => $invoiceNumber,
            ]);
            $cancelUrl = route('tenant.payments.online', $payment);

            $checkout = $doku->createCheckout(
                payment: $payment,
                callbackUrl: $callbackUrl,
                cancelUrl: $cancelUrl,
                invoiceNumber: $invoiceNumber,
            );

            if (Payment::hasGatewayColumns()) {
                $payment->update([
                    'gateway_invoice' => $checkout['invoice_number'],
                    'gateway_url' => $checkout['payment_url'],
                    'gateway_expired_at' => $checkout['expired_at'],
                ]);
            }

            return redirect()->away($checkout['payment_url']);
        } catch (\Throwable $e) {
            Log::error('DOKU Checkout gagal dibuat', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Gagal membuka halaman pembayaran DOKU. Silakan coba beberapa saat lagi atau gunakan transfer manual.');
        }
    }

    public function finish(Request $request, Payment $payment, DokuService $doku): RedirectResponse
    {
        abort_unless($payment->user_id === $request->user()->id, 403);

        $payment->refresh();
        if ($payment->isPaid()) {
            return redirect()->route('tenant.payments')
                ->with('success', 'Pembayaran periode '.$payment->periodLabel().' sudah tercatat Lunas.');
        }

        $invoice = $this->resolveOwnedInvoice($payment, $request->query('invoice'), $doku);

        if ($invoice && $doku->isConfigured()) {
            $this->syncStatusFromDoku($payment, $invoice, $doku);
            $payment->refresh();
        }

        if ($payment->isPaid()) {
            return redirect()->route('tenant.payments')
                ->with('success', 'Pembayaran periode '.$payment->periodLabel().' berhasil dikonfirmasi otomatis melalui DOKU.');
        }

        return redirect()->route('tenant.payments.online', array_filter([
            'payment' => $payment->id,
            'invoice' => $invoice,
        ]))->with('success', 'Sesi pembayaran DOKU telah dibuka. Jika Anda sudah menyelesaikan pembayaran, status tagihan akan diperbarui otomatis atau tekan Cek Status Pembayaran.');
    }

    public function checkStatus(Request $request, Payment $payment, DokuService $doku): RedirectResponse
    {
        abort_unless($payment->user_id === $request->user()->id, 403);

        $payment->refresh();
        if ($payment->isPaid()) {
            return redirect()->route('tenant.payments')
                ->with('success', 'Tagihan periode '.$payment->periodLabel().' sudah tercatat Lunas.');
        }

        if (! $doku->isConfigured()) {
            return back()->with('error', 'Kredensial DOKU belum dikonfigurasi pada server.');
        }

        $invoice = $this->resolveOwnedInvoice($payment, $request->input('invoice'), $doku);
        if (! $invoice) {
            return back()->with('error', 'Belum ada sesi invoice DOKU untuk tagihan ini. Klik Bayar Sekarang via DOKU terlebih dahulu.');
        }

        $status = $this->syncStatusFromDoku($payment, $invoice, $doku);
        $payment->refresh();

        if ($payment->isPaid()) {
            return redirect()->route('tenant.payments')
                ->with('success', 'Pembayaran periode '.$payment->periodLabel().' telah Lunas melalui DOKU.');
        }

        if ($status === null) {
            return back()->with('error', 'Belum dapat mengecek status ke server DOKU saat ini. Silakan coba lagi sebentar lagi.');
        }

        return back()->with('error', 'Status pembayaran di DOKU saat ini masih '.$status.'. Selesaikan pembayaran terlebih dahulu atau buat sesi baru bila sudah kedaluwarsa.');
    }

    public function notification(Request $request, DokuService $doku): JsonResponse
    {
        $rawBody = $request->getContent();

        $isValid = $doku->verifyNotificationSignature(
            clientId: $request->header('Client-Id'),
            requestId: $request->header('Request-Id'),
            requestTimestamp: $request->header('Request-Timestamp'),
            incomingSignature: $request->header('Signature'),
            rawBody: $rawBody,
            requestTarget: '/api/doku/notification'
        );

        if (! $isValid) {
            Log::warning('DOKU Notification ditolak: signature tidak valid', [
                'client_id' => $request->header('Client-Id'),
                'request_id' => $request->header('Request-Id'),
            ]);

            return response()->json(['message' => 'Invalid signature'], 401);
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return response()->json(['message' => 'Invalid JSON payload'], 400);
        }

        $invoiceNumber = trim((string) data_get($payload, 'order.invoice_number', ''));
        $txStatus = strtoupper(trim((string) data_get($payload, 'transaction.status', '')));

        $payment = $this->findPaymentByInvoice($invoiceNumber, $doku);
        if (! $payment) {
            Log::info('DOKU Notification diterima untuk invoice yang tidak terdaftar di tabel payments', [
                'invoice_number' => $invoiceNumber,
                'status' => $txStatus,
            ]);

            return response()->json(['status' => 'ignored', 'reason' => 'invoice_not_found'], 200);
        }

        if ($txStatus === 'SUCCESS') {
            $paidAmount = (int) round((float) (data_get($payload, 'order.amount') ?? data_get($payload, 'transaction.amount', 0)));
            $channel = $this->extractChannelLabel($payload);

            $this->markPaymentPaid($payment, $invoiceNumber, $paidAmount, $channel);
        } else {
            Log::info('DOKU Notification status non-sukses diterima', [
                'payment_id' => $payment->id,
                'invoice_number' => $invoiceNumber,
                'status' => $txStatus,
            ]);
        }

        return response()->json(['status' => 'ok'], 200);
    }

    private function syncStatusFromDoku(Payment $payment, string $invoiceNumber, DokuService $doku): ?string
    {
        try {
            $payload = $doku->fetchOrderStatus($invoiceNumber);
        } catch (\Throwable $e) {
            Log::warning('Gagal sinkronisasi status DOKU', [
                'payment_id' => $payment->id,
                'invoice_number' => $invoiceNumber,
                'error' => $e->getMessage(),
            ]);

            return null;
        }

        $txStatus = strtoupper(trim((string) (data_get($payload, 'transaction.status') ?: data_get($payload, 'order.status', 'PENDING'))));

        if ($txStatus === 'SUCCESS') {
            $returnedInvoice = trim((string) data_get($payload, 'order.invoice_number', $invoiceNumber));
            if ($this->resolveOwnedInvoice($payment, $returnedInvoice, $doku) === null) {
                return 'INVALID_INVOICE';
            }

            $paidAmount = (int) round((float) (data_get($payload, 'order.amount') ?? data_get($payload, 'transaction.amount', 0)));
            $channel = $this->extractChannelLabel($payload);

            $this->markPaymentPaid($payment, $returnedInvoice, $paidAmount, $channel);
        }

        return $txStatus;
    }

    private function markPaymentPaid(Payment $payment, string $invoiceNumber, int $paidAmount, string $channel): void
    {
        DB::transaction(function () use ($payment, $invoiceNumber, $paidAmount, $channel): void {
            $locked = Payment::lockForUpdate()->find($payment->id);
            if (! $locked || $locked->status === 'lunas') {
                return;
            }

            $expectedAmount = (int) round((float) $locked->amount);
            if ($paidAmount > 0 && $paidAmount !== $expectedAmount) {
                Log::error('DOKU Notification nominal tidak cocok dengan tagihan', [
                    'payment_id' => $locked->id,
                    'invoice_number' => $invoiceNumber,
                    'expected' => $expectedAmount,
                    'received' => $paidAmount,
                ]);

                return;
            }

            $cleanChannel = preg_replace('/[^a-z0-9_]/', '_', strtolower($channel)) ?: 'checkout';
            $method = substr('doku_'.$cleanChannel, 0, 30);
            $note = substr('Lunas otomatis via DOKU ('.$channel.' · '.$invoiceNumber.')', 0, 255);

            $updates = [
                'status' => 'lunas',
                'method' => $method,
                'paid_at' => $locked->paid_at ?? now(),
                'verified_at' => now(),
                'admin_note' => $note,
            ];

            if (Payment::hasGatewayColumns()) {
                $updates['gateway_invoice'] = $invoiceNumber;
            }

            $locked->update($updates);
        });
    }

    private function findPaymentByInvoice(string $invoiceNumber, DokuService $doku): ?Payment
    {
        if ($invoiceNumber === '') {
            return null;
        }

        $extractedId = $doku->extractPaymentIdFromInvoice($invoiceNumber);

        if (Payment::hasGatewayColumns()) {
            $byColumn = Payment::where('gateway_invoice', $invoiceNumber)->first();
            if ($byColumn) {
                return $byColumn;
            }
        }

        if ($extractedId !== null) {
            return Payment::find($extractedId);
        }

        return null;
    }

    private function resolveOwnedInvoice(Payment $payment, mixed $candidate, DokuService $doku): ?string
    {
        $invoice = trim((string) ($candidate ?: ($payment->gateway_invoice ?? '')));
        if ($invoice === '') {
            return null;
        }

        if ($doku->extractPaymentIdFromInvoice($invoice) === $payment->id) {
            return $invoice;
        }

        if (filled($payment->gateway_invoice) && hash_equals((string) $payment->gateway_invoice, $invoice)) {
            return $invoice;
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function extractChannelLabel(array $payload): string
    {
        return (string) (
            data_get($payload, 'payment.payment_channel')
            ?? data_get($payload, 'channel.id')
            ?? data_get($payload, 'acquirer.id')
            ?? data_get($payload, 'service.id')
            ?? 'Checkout'
        );
    }
}
