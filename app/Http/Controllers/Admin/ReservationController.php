<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\`Reser`vation;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReservationController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.reservations.index', [
            'reservations' => Reservation::with(['room', 'user'])
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->latest()->get(),
            'statuses' => Reservation::STATUSES,
        ]);
    }

    public function decide(Request $request, Reservation $reservation)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:disetujui,ditolak'],
            'admin_note' => ['nullable', 'string', 'max:255'],
        ]);

        $error = DB::transaction(function () use ($reservation, $data) {
            $reservation = Reservation::lockForUpdate()->findOrFail($reservation->id);
            $room = Room::lockForUpdate()->findOrFail($reservation->room_id);

            if ($reservation->status !== 'menunggu') {
                return 'Reservasi '.$reservation->code.' sudah diputuskan sebelumnya.';
            }

            if ($data['decision'] === 'disetujui') {
                if ($room->status === 'terisi' || $room->tenancies()->where('status', 'aktif')->exists()) {
                    return 'Kamar '.$room->code.' sudah terisi kontrak aktif; reservasi tidak dapat disetujui.';
                }

                $tenancy = Tenancy::create([
                    'user_id' => $reservation->user_id,
                    'room_id' => $reservation->room_id,
                    'reservation_id' => $reservation->id,
                    'start_date' => $reservation->start_date,
                    'end_date' => $reservation->endDate(),
                    'monthly_price' => $room->price,
                    'status' => 'aktif',
                ]);

                Payment::create([
                    'tenancy_id' => $tenancy->id,
                    'user_id' => $tenancy->user_id,
                    'period' => $tenancy->start_date->format('Y-m'),
                    'amount' => $tenancy->monthly_price,
                    'due_date' => $tenancy->start_date,
                    'status' => 'belum_bayar',
                ]);

                $room->update(['status' => 'terisi']);
                $reservation->user->update(['role' => User::ROLE_PENGHUNI]);
            } elseif ($room->status === 'booking' && ! $room->tenancies()->where('status', 'aktif')->exists()) {
                // kamar kembali tersedia bila pengajuan ditolak dan tidak ada kontrak aktif lain
                $room->update(['status' => 'tersedia']);
            }

            $reservation->update([
                'status' => $data['decision'],
                'admin_note' => $data['admin_note'] ?? null,
                'decided_at' => now(),
            ]);

            return null;
        });

        if ($error) {
            return back()->with('error', $error);
        }

        return back()->with('success', 'Reservasi '.$reservation->code.' '
            .Reservation::STATUSES[$data['decision']].'.');
    }
}
