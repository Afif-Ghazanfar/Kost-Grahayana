<?php

namespace App\Http\Controllers;

use App\Models\Room;

class HomeController extends Controller
{
    public function index()
    {
        $rooms = Room::orderBy('code')->get();
        $placeholderUrl = asset('images/room-placeholder.svg');
        $defaultCardUrl = asset(config('kos.images.card'));

        $typePhotos = [];
        foreach (config('kos.room_types') as $type) {
            $sample = $rooms
                ->where('type', $type['name'])
                ->first(function (Room $room) use ($placeholderUrl) {
                    if (! filled($room->photo)) {
                        return false;
                    }

                    if ($room->photo === 'grahayana-card.jpg' || $room->photo === config('kos.images.card')) {
                        return false;
                    }

                    return $room->photoUrl() !== $placeholderUrl;
                });

            $typePhotos[$type['name']] = $sample ? $sample->photoUrl() : $defaultCardUrl;
        }

        return view('home', [
            'featured' => $rooms->where('status', 'tersedia')->take(3),
            'rooms' => $rooms,
            'typePhotos' => $typePhotos,
            'stats' => [
                'total' => $rooms->count(),
                'tersedia' => $rooms->where('status', 'tersedia')->count(),
                'booking' => $rooms->where('status', 'booking')->count(),
                'terisi' => $rooms->where('status', 'terisi')->count(),
            ],
        ]);
    }
}
