<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReservationController extends Controller
{
    public function create(Request $request)
    {
        return view('reservations.create', [
            'room' => Room::findOrFail($request->route('room')),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'max:20'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'duration_months' => ['required', 'integer', 'min:1', 'max:24'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $room = null;

        $reservation = DB::transaction(function () use ($data, $request, &$room) {
            $room = Room::lockForUpdate()->findOrFail($data['room_id']);

            $alreadyBooked = $room->status !== 'tersedia'
                || $room->reservations()->where('status', 'menunggu')->exists();

            if ($alreadyBooked) {
                return null;
            }

            $reservation = Reservation::create($data + [
                'user_id' => $request->user()->id,
                'code' => Reservation::generateCode(),
                'status' => 'menunggu',
            ]);

            // status kamar menjadi Booking selama pengajuan menunggu validasi admin
            $room->update(['status' => 'booking']);

            return $reservation;
        });

        if (! $reservation) {
            return back()->with('error', 'Kamar '.$room->code.' sudah dipesan atau tidak tersedia. Silakan pilih kamar lain.');
        }

        return redirect()->route('reservations.track', $reservation->code)
            ->with('success', 'Pengajuan reservasi terkirim. Simpan kode '.$reservation->code.' untuk melacak status.');
    }

    public function index(Request $request)
    {
        return view('reservations.index', [
            'reservations' => $request->user()->reservations()->with('room')->latest()->get(),
        ]);
    }

    public function track(?string $code = null)
    {
        $code = strtoupper(trim((string) $code));
        $reservation = null;

        if ($code !== '') {
            $reservation = Reservation::with('room')->whereRaw('UPPER(code) = ?', [$code])->first();

            if (! $reservation) {
                return back()->with('error', 'Kode reservasi tidak ditemukan.')->withInput();
            }
        }

        return view('reservations.track', ['reservation' => $reservation, 'code' => $code]);
    }
}
