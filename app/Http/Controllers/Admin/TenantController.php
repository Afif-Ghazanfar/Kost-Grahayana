<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TenantController extends Controller
{
    public function index()
    {
        return view('admin.tenants.index', [
            'tenancies' => Tenancy::with(['user', 'room'])->orderByDesc('status')->orderByDesc('start_date')->get(),
            'tenants' => User::where('role', User::ROLE_PENGHUNI)->orderBy('name')->get(),
            'residents' => User::where('role', User::ROLE_PENGHUNI)->count(),
            'availableRooms' => Room::where('status', '!=', 'terisi')->orderBy('code')->get(),
            'endingSoon' => Tenancy::with(['user', 'room'])->endingSoon(7)->orderBy('end_date')->get(),
            'activeTenancies' => Tenancy::with(['user', 'room'])->active()->orderBy('start_date')->get(),
            'cancelRequests' => Tenancy::with(['user', 'room'])->whereNotNull('cancel_requested_at')
                ->orderBy('cancel_requested_at')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:6', 'max:40'],
        ]);

        $user = User::create($data + [
            'role' => User::ROLE_PENGHUNI,
            'email_verified_at' => now(),
        ]);

        return back()->with('success', 'Penghuni '.$user->name.' ditambahkan. Password awal: '.$data['password']);
    }

    public function storeTenancy(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'room_id' => ['required', 'exists:rooms,id'],
            'start_date' => ['required', 'date'],
            'duration_months' => ['required', 'integer', 'min:1', 'max:24'],
        ]);

        $tenancy = DB::transaction(function () use ($data) {
            $room = Room::lockForUpdate()->findOrFail($data['room_id']);

            if ($room->status === 'terisi' || $room->tenancies()->where('status', 'aktif')->exists()) {
                return null;
            }

            $tenancy = Tenancy::create([
                'user_id' => $data['user_id'],
                'room_id' => $room->id,
                'start_date' => $data['start_date'],
                'end_date' => Carbon::parse($data['start_date'])->addMonths((int) $data['duration_months']),
                'monthly_price' => $room->price,
                'status' => 'aktif',
            ]);

            $room->update(['status' => 'terisi']);

            Payment::create([
                'tenancy_id' => $tenancy->id,
                'user_id' => $tenancy->user_id,
                'period' => $tenancy->start_date->format('Y-m'),
                'amount' => $tenancy->monthly_price,
                'due_date' => $tenancy->start_date,
                'status' => 'belum_bayar',
            ]);

            return $tenancy;
        });

        if (! $tenancy) {
            return back()->with('error', 'Kamar sudah memiliki kontrak aktif; kontrak baru tidak dapat dibuat.');
        }

        return back()->with('success', 'Kontrak sewa kamar '.$tenancy->room->code.' dibuat; tagihan periode pertama otomatis diterbitkan.');
    }

    public function endTenancy(Request $request, Tenancy $tenancy)
    {
        $error = DB::transaction(function () use ($tenancy) {
            $tenancy = Tenancy::lockForUpdate()->findOrFail($tenancy->id);

            if (! $tenancy->isActive()) {
                return 'Kontrak '.$tenancy->user->name.' ('.$tenancy->room->code.') berstatus '.$tenancy->statusLabel().', tidak dapat diakhiri lagi.';
            }

            $tenancy->update(['status' => Tenancy::STATUS_SELESAI, 'cancel_requested_at' => null]);

            $this->releaseRoom($tenancy);

            return null;
        });

        if ($error) {
            return back()->with('error', $error);
        }

        return back()->with('success', 'Kontrak '.$tenancy->user->name.' ('.$tenancy->room->code.') diakhiri; kamar kembali tersedia.');
    }

    /** Pengelola membatalkan sewa atas inisiatif sendiri, alasan wajib dicatat. */
    public function cancelTenancy(Request $request, Tenancy $tenancy)
    {
        $data = $request->validate([
            'cancel_note' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'cancel_note.required' => 'Tuliskan alasan pembatalan agar tercatat pada kontrak penghuni.',
            'cancel_note.min' => 'Alasan pembatalan minimal 5 karakter.',
        ]);

        $error = DB::transaction(function () use ($tenancy, $data) {
            $tenancy = Tenancy::lockForUpdate()->findOrFail($tenancy->id);

            if (! $tenancy->isActive()) {
                return 'Kontrak '.$tenancy->user->name.' ('.$tenancy->room->code.') berstatus '.$tenancy->statusLabel().'.';
            }

            $tenancy->update([
                'status' => Tenancy::STATUS_DIBATALKAN,
                'cancel_note' => $data['cancel_note'],
                'cancelled_at' => now(),
                'cancelled_by' => 'pengelola',
            ]);

            $this->releaseRoom($tenancy);

            return null;
        });

        if ($error) {
            return back()->with('error', $error);
        }

        return back()->with('success', 'Sewa '.$tenancy->user->name.' ('.$tenancy->room->code.') dibatalkan oleh pengelola; kamar kembali tersedia.');
    }

    /** Pengelola memutuskan permintaan pembatalan dari penghuni. */
    public function decideCancellation(Request $request, Tenancy $tenancy)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:setujui,tolak'],
            'cancel_note' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'cancel_note.required' => 'Tuliskan catatan keputusan untuk penghuni.',
            'cancel_note.min' => 'Catatan keputusan minimal 5 karakter.',
        ]);

        $error = DB::transaction(function () use ($tenancy, $data) {
            $tenancy = Tenancy::lockForUpdate()->findOrFail($tenancy->id);

            if (! $tenancy->hasCancelRequest()) {
                return 'Tidak ada permintaan pembatalan yang menunggu keputusan pada kontrak ini.';
            }

            if ($data['decision'] === 'tolak') {
                $tenancy->update([
                    'cancel_requested_at' => null,
                    'cancel_note' => 'Ditolak pengelola: '.$data['cancel_note'],
                ]);

                return null;
            }

            if (! $tenancy->isActive()) {
                return 'Kontrak '.$tenancy->user->name.' ('.$tenancy->room->code.') berstatus '.$tenancy->statusLabel().'.';
            }

            $tenancy->update([
                'status' => Tenancy::STATUS_DIBATALKAN,
                'cancel_note' => $data['cancel_note'],
                'cancelled_at' => now(),
                'cancelled_by' => 'penghuni',
            ]);

            $this->releaseRoom($tenancy);

            return null;
        });

        if ($error) {
            return back()->with('error', $error);
        }

        $pesan = $data['decision'] === 'tolak'
            ? 'Permintaan pembatalan '.$tenancy->user->name.' ditolak; kontrak tetap berjalan.'
            : 'Permintaan pembatalan '.$tenancy->user->name.' disetujui; kontrak ditutup dan kamar kembali tersedia.';

        return back()->with('success', $pesan);
    }

    private function releaseRoom(Tenancy $tenancy): void
    {
        $room = Room::lockForUpdate()->findOrFail($tenancy->room_id);

        if (! $room->tenancies()->where('status', Tenancy::STATUS_AKTIF)->exists()) {
            $room->update(['status' => 'tersedia']);
        }
    }
}
