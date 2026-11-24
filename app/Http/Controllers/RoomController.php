<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->only(['q', 'type', 'status', 'min', 'max']);

        return view('rooms.index', [
            'rooms' => Room::filter($filters)->get(),
            'filters' => $filters,
            'types' => Room::TYPES,
            'statuses' => Room::STATUSES,
        ]);
    }

    public function show(Room $room)
    {
        return view('rooms.show', [
            'room' => $room,
            'others' => Room::where('id', '!=', $room->id)->where('status', 'tersedia')->take(3)->get(),
        ]);
    }
}
