<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Tenancy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.payments.index', [
            'pending' => Payment::with(['user', 'tenancy.room'])->where('status', 'menunggu_verifikasi')->oldest('paid_at')->get(),
            'history' => Payment::with(['user', 'tenancy.room'])->whereIn('status', ['lunas', 'ditolak'])
                ->latest('verified_at')->take(20)->get(),
        ]);
    }

    public function verify(Request $request, Payment $payment)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:lunas,ditolak'],
            'admin_note' => ['nullable', 'string', 'max:255'],
        ]);

        $approved = DB::transaction(function () use ($payment, $data, $request) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);

            if ($payment->status !== 'menunggu_verifikasi') {
                return null;
            }

            $payment->update([
                'status' => $data['decision'],
                'admin_note' => $data['admin_note'] ?? null,
                'verified_at' => now(),
                'verified_by' => $request->user()->id,
            ]);

            return $payment;
        });

        if (! $approved) {
            return back()->with('error', 'Pembayaran periode '.$payment->periodLabel().' berstatus '
                .$payment->statusLabel().' sehingga tidak dapat diverifikasi.');
        }

        return back()->with('success', 'Pembayaran periode '.$approved->periodLabel().' dari '
            .$approved->user->name.' ditandai '.$approved->statusLabel().'.');
    }

    public function storeInvoice(Request $request)
    {
        $request->validate(['period' => ['required', 'regex:/^\d{4}-\d{2}$/']]);

        $created = 0;
        foreach (Tenancy::where('status', 'aktif')->get() as $tenancy) {
            if ($tenancy->payments()->where('period', $request->string('period'))->exists()) {
                continue;
            }

            Payment::create([
                'tenancy_id' => $tenancy->id,
                'user_id' => $tenancy->user_id,
                'period' => $request->string('period'),
                'amount' => $tenancy->monthly_price,
                'due_date' => now()->setDate((int) substr($request->string('period'), 0, 4),
                    (int) substr($request->string('period'), 5, 2), 10)->startOfDay(),
                'status' => 'belum_bayar',
            ]);
            $created++;
        }

        return back()->with('success', $created.' tagihan periode '.$request->string('period').' dibuat.');
    }
}
