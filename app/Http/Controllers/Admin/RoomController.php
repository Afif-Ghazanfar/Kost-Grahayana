<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Support\Uploads;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function index()
    {
        return view('admin.rooms.index', ['rooms' => Room::orderBy('code')->get()]);
    }

    public function create()
    {
        return view('admin.rooms.form', ['room' => new Room(['status' => 'tersedia', 'type' => 'Standar'])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['photo'] = $request->hasFile('photo') ? Uploads::store($request->file('photo'), 'kamar') : null;

        Room::create($data);

        return redirect()->route('admin.rooms.index')->with('success', 'Kamar baru berhasil ditambahkan.');
    }

    public function edit(Room $room)
    {
        return view('admin.rooms.form', ['room' => $room]);
    }

    public function update(Request $request, Room $room)
    {
        $data = $this->validated($request, $room);

        if ($request->hasFile('photo')) {
            $data['photo'] = Uploads::store($request->file('photo'), 'kamar');
        }

        $room->update($data);

        return redirect()->route('admin.rooms.index')->with('success', 'Data kamar '.$room->code.' diperbarui.');
    }

    public function updateStatus(Request $request, Room $room)
    {
        $data = $request->validate(['status' => ['required', 'in:tersedia,booking,terisi']]);

        if ($data['status'] === 'tersedia' && $room->tenancies()->where('status', 'aktif')->exists()) {
            return back()->with('error', 'Kamar '.$room->code.' masih memiliki kontrak aktif; status tidak dapat diubah menjadi tersedia.');
        }

        $room->update($data);

        return back()->with('success', 'Status kamar '.$room->code.' diubah menjadi '.$room->statusLabel().'.');
    }

    public function destroy(Room $room)
    {
        $room->delete();

        return redirect()->route('admin.rooms.index')->with('success', 'Kamar '.$room->code.' dihapus.');
    }

    private function validated(Request $request, ?Room $room = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:10', 'unique:rooms,code,'.($room?->id ?? 'NULL')],
            'name' => ['required', 'string', 'max:60'],
            'type' => ['required', 'in:'.implode(',', Room::TYPES)],
            'price' => ['required', 'numeric', 'min:0'],
            'size_m2' => ['nullable', 'integer', 'min:1', 'max:200'],
            'facilities' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'in:tersedia,booking,terisi'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);
    }
}
