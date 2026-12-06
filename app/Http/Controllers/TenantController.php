<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceTicket;
use App\Models\Payment;
use App\Models\Tenancy;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TenantController extends Controller
{
    public function dashboard(Request $request)
    {
        $tenancy = $request->user()->activeTenancy();

        return view('tenant.dashboard', [
            'tenancy' => $tenancy,
            'payments' => $tenancy ? $tenancy->payments()->orderByDesc('due_date')->get() : collect(),
            'tickets' => $request->user()->tickets()->with('room')->latest()->take(5)->get(),
            'cancelled' => $request->user()->tenancies()->with('room')
                ->where('status', \App\Models\Tenancy::STATUS_DIBATALKAN)
                ->latest('cancelled_at')->first(),
        ]);
    }

    public function payments(Request $request)
    {
        $tenancy = $request->user()->activeTenancy();

        return view('tenant.payments', [
            'tenancy' => $tenancy,
            'payments' => $tenancy ? $tenancy->payments()->orderByDesc('due_date')->get() : collect(),
        ]);
    }

    public function uploadProof(Request $request, Payment $payment)
    {
        abort_unless($payment->user_id === $request->user()->id, 403);

        if ($payment->status === 'lunas' || $payment->status === 'menunggu_verifikasi') {
            return back()->with('error', 'Tagihan periode '.$payment->periodLabel().' berstatus '
                .$payment->statusLabel().'; bukti tidak dapat diunggah ulang.');
        }

        $data = $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        $updated = DB::transaction(function () use ($payment, $data) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);

            if ($payment->status === 'lunas' || $payment->status === 'menunggu_verifikasi') {
                return null;
            }

            $payment->update([
                'proof' => Uploads::store($data['proof'], 'bukti'),
                'status' => 'menunggu_verifikasi',
                'paid_at' => now(),
                'admin_note' => $payment->proof ? 'Bukti diperbarui '.now()->format('d/m/Y H:i') : null,
            ]);

            return $payment;
        });

        if (! $updated) {
            return back()->with('error', 'Tagihan periode '.$payment->periodLabel().' tidak dapat diunggah ulang.');
        }

        return back()->with('success', 'Bukti pembayaran terkirim dan menunggu verifikasi admin.');
    }

    public function requestCancellation(Request $request)
    {
        $data = $request->validate([
            'cancel_reason' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'cancel_reason.required' => 'Tuliskan alasan pembatalan sewa.',
            'cancel_reason.min' => 'Alasan pembatalan minimal 10 karakter agar pengelola dapat meninjaunya.',
        ]);

        $tenancy = $request->user()->activeTenancy();

        if (! $tenancy) {
            return back()->with('error', 'Tidak ada kontrak sewa aktif yang dapat dibatalkan.');
        }

        if ($tenancy->hasCancelRequest()) {
            return back()->with('error', 'Permintaan pembatalan untuk kamar '.$tenancy->room->code.' sudah dikirim dan sedang ditinjau pengelola.');
        }

        $tenancy->update([
            'cancel_requested_at' => now(),
            'cancel_reason' => $data['cancel_reason'],
            'cancel_note' => null,
        ]);

        return back()->with('success', 'Permintaan pembatalan sewa kamar '.$tenancy->room->code.' terkirim beserta alasannya. Pengelola akan menghubungi Anda.');
    }

    public function onlinePayment(Request $request, Payment $payment)
    {
        abort_unless($payment->user_id === $request->user()->id, 403);

        $doku = app(\App\Services\DokuService::class);
        $queryInvoice = trim((string) $request->query('invoice', ''));
        $activeInvoice = ($doku->extractPaymentIdFromInvoice($queryInvoice) === $payment->id)
            ? $queryInvoice
            : $payment->gateway_invoice;

        return view('tenant.gateway', [
            'payment' => $payment,
            'tenancy' => $payment->tenancy,
            'dokuReady' => $doku->isConfigured(),
            'activeInvoice' => $activeInvoice,
        ]);
    }

    public function tickets(Request $request)
    {
        return view('tenant.tickets', [
            'tickets' => $request->user()->tickets()->with('room')->latest()->get(),
            'ticket' => $request->filled('ticket')
                ? $request->user()->tickets()->with('room')->find($request->integer('ticket'))
                : null,
            'tenancy' => $request->user()->activeTenancy(),
        ]);
    }

    public function storeTicket(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'category' => ['required', 'in:'.implode(',', MaintenanceTicket::CATEGORIES)],
            'description' => ['required', 'string', 'max:1000'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:4096'],
        ]);

        $tenancy = $request->user()->activeTenancy();

        if (! $tenancy) {
            return back()->with('error', 'Laporan hanya dapat dikirim setelah Anda memiliki kontrak sewa aktif.');
        }

        $ticket = MaintenanceTicket::create([
            'code' => MaintenanceTicket::generateCode(),
            'user_id' => $request->user()->id,
            'room_id' => $tenancy->room_id,
            'category' => $data['category'],
            'title' => $data['title'],
            'description' => $data['description'],
            'photo' => isset($data['photo']) ? Uploads::store($data['photo'], 'laporan') : null,
            'status' => 'pending',
        ]);

        return redirect()->route('tenant.tickets', ['ticket' => $ticket->id])
            ->with('success', 'Laporan '.$ticket->code.' terkirim. Status awal: Pending.');
    }
}
