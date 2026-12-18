<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function index(Request $request)
    {
        $query = Room::withCount('rentals');

        if ($request->filled('search')) {
            $query->where('room_number', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('floor')) {
            $query->where('floor', $request->floor);
        }

        $rooms = $query->orderBy('room_number')->paginate(10)->withQueryString();
        $floors = Room::select('floor')->distinct()->orderBy('floor')->pluck('floor');

        return view('rooms.index', compact('rooms', 'floors'));
    }

    public function create()
    {
        abort_unless(in_array(auth()->user()->role, ['owner', 'admin']), 403, 'Hanya owner yang dapat mengisi data kamar.');

        return view('rooms.create');
    }

    public function store(Request $request)
    {
        abort_unless(in_array(auth()->user()->role, ['owner', 'admin']), 403, 'Hanya owner yang dapat mengisi data kamar.');

        $request->validate([
            'room_number' => 'required|string|unique:rooms,room_number',
            'floor' => 'nullable|string',
            'room_type' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'status' => 'required|in:available,occupied,maintenance,inactive',
            'facilities' => 'nullable|string',
            'description' => 'nullable|string',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $data = $request->except('photo');

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('rooms', 'public');
        }

        Room::create($data);

        return redirect()->route('rooms.index')->with('success', 'Kamar berhasil ditambahkan.');
    }

    public function show(string $id)
    {
        $room = Room::with(['rentals' => fn ($q) => $q->with('tenant')->latest()])->findOrFail($id);
        return view('rooms.show', compact('room'));
    }

    public function edit(string $id)
    {
        abort_unless(in_array(auth()->user()->role, ['owner', 'admin']), 403, 'Hanya owner yang dapat mengedit data.');
        $room = Room::findOrFail($id);
        return view('rooms.edit', compact('room'));
    }

    public function update(Request $request, string $id)
    {
        abort_unless(in_array(auth()->user()->role, ['owner', 'admin']), 403, 'Hanya owner yang dapat mengedit data.');
        $room = Room::findOrFail($id);

        $request->validate([
            'room_number' => 'required|string|unique:rooms,room_number,' . $room->id,
            'floor' => 'nullable|string',
            'room_type' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'status' => 'required|in:available,occupied,maintenance,inactive',
            'facilities' => 'nullable|string',
            'description' => 'nullable|string',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $data = $request->except('photo');

        if ($request->hasFile('photo')) {
            if ($room->photo) {
                \Storage::disk('public')->delete($room->photo);
            }
            $data['photo'] = $request->file('photo')->store('rooms', 'public');
        }

        $room->update($data);

        return redirect()->route('rooms.index')->with('success', 'Kamar berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        abort_unless(in_array(auth()->user()->role, ['owner', 'admin']), 403, 'Hanya owner yang dapat menghapus data.');
        $room = Room::findOrFail($id);

        if ($room->status === 'occupied') {
            return redirect()->route('rooms.index')->with('error', 'Kamar yang sedang ditempati tidak dapat dihapus.');
        }

        if ($room->photo) {
            \Storage::disk('public')->delete($room->photo);
        }

        $room->delete();

        return redirect()->route('rooms.index')->with('success', 'Kamar berhasil dihapus.');
    }
}