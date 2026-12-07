<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MaintenanceTicket;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;

class DashboardController extends Controller
{
    public function index()
    {
        $rooms = Room::all();
        $total = max($rooms->count(), 1);

        return view('admin.dashboard', [
            'rooms' => $rooms,
            'stats' => [
                'okupansi' => round($rooms->where('status', 'terisi')->count() / $total * 100),
                'tersedia' => $rooms->where('status', 'tersedia')->count(),
                'booking' => $rooms->where('status', 'booking')->count(),
                'terisi' => $rooms->where('status', 'terisi')->count(),
                'penghuni' => User::where('role', User::ROLE_PENGHUNI)->count(),
                'pendapatan' => Payment::where('status', 'lunas')
                    ->where('period', now()->format('Y-m'))->sum('amount'),
                'tagihan_tertunggak' => Payment::whereIn('status', ['belum_bayar', 'ditolak'])->count(),
            ],
            'pendingReservations' => Reservation::with(['room', 'user'])->where('status', 'menunggu')->latest()->get(),
            'pendingPayments' => Payment::with(['user', 'tenancy.room'])->where('status', 'menunggu_verifikasi')->latest()->get(),
            'openTickets' => MaintenanceTicket::with(['user', 'room'])->whereIn('status', ['pending', 'diproses'])->latest()->get(),
            'endingSoon' => Tenancy::with(['user', 'room'])->endingSoon(7)->orderBy('end_date')->get(),
        ]);
    }

    public function sendReminders(): RedirectResponse
    {
        Artisan::call('kos:ingatkan-sewa', ['--milestone' => '7,3,1']);
        $output = trim(Artisan::output());

        return back()->with(
            'success',
            'Pengecekan pengingat masa sewa (H-7, H-3, H-1) selesai dijalankan. '.$output
        );
    }
}
