<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MaintenanceTicket;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $tickets = MaintenanceTicket::with(['user', 'room'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest()->get();

        return view('admin.tickets.index', ['tickets' => $tickets, 'statuses' => MaintenanceTicket::STATUSES]);
    }

    public function update(Request $request, MaintenanceTicket $ticket)
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,diproses,selesai'],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        $ticket->update([
            'status' => $data['status'],
            'admin_note' => $data['admin_note'] ?? $ticket->admin_note,
            'resolved_at' => $data['status'] === 'selesai' ? now() : null,
        ]);

        return back()->with('success', 'Tiket '.$ticket->code.' diperbarui menjadi '.$ticket->statusLabel().'.');
    }
}
