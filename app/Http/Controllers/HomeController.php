<?php

namespace App\Http\Controllers;

use App\Models\Room;

class HomeController extends Controller
{
    public function index()
    {
        $rooms = Room::orderBy('code')->get();

        return view('home', [
            'featured' => $rooms->where('status', 'tersedia')->take(3),
            'rooms' => $rooms,
            'stats' => [
                'total' => $rooms->count(),
                'tersedia' => $rooms->where('status', 'tersedia')->count(),
                'booking' => $rooms->where('status', 'booking')->count(),
                'terisi' => $rooms->where('status', 'terisi')->count(),
            ],
        ]);
    }
}
