<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Room;
use App\Http\Controllers\Controller;
use App\Models\ClosedRoom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClosedRoomController extends Controller
{
    /**
     * Liste les salles fermées et celles qui peuvent encore être fermées.
     */
    public function index(): View
    {
        $closedRooms = ClosedRoom::query()->orderBy('room')->get();
        $closedRoomValues = $closedRooms->pluck('room')->all();

        return view('admin.closed-rooms', [
            'closedRooms' => $closedRooms,
            'openRooms' => collect(Room::cases())
                ->reject(fn (Room $room): bool => in_array($room->value, $closedRoomValues, true))
                ->values(),
        ]);
    }

    /**
     * Ferme une salle avec un motif.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'room' => ['required', 'string', Rule::in(Room::values()), Rule::unique('closed_rooms', 'room')],
            'reason' => ['required', 'string', 'max:255'],
        ], [
            'room.required' => 'Choisissez une salle.',
            'room.in' => 'Choisissez une salle valide.',
            'room.unique' => 'Cette salle est déjà fermée.',
            'reason.required' => 'Indiquez le motif de la fermeture.',
            'reason.max' => 'Le motif ne peut pas dépasser 255 caractères.',
        ]);

        ClosedRoom::query()->create($validated);

        return to_route('admin.closed-rooms')->with('status', 'Salle fermée.');
    }

    /**
     * Rouvre une salle fermée.
     */
    public function destroy(ClosedRoom $closedRoom): RedirectResponse
    {
        $closedRoom->delete();

        return to_route('admin.closed-rooms')->with('status', 'Salle rouverte.');
    }
}
