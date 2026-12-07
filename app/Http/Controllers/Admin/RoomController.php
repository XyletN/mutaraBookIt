<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomStatusLog;
use App\Services\AuditService;
use App\Services\RoomStatusService;
use App\Support\Presenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RoomController extends Controller
{
    public function index(Request $request, RoomStatusService $roomStatus): Response
    {
        $filters = $request->only(['search', 'building', 'status']);
        $perPage = 15;

        $rooms = Room::query()
            ->withTrashed()
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('room_number', 'like', "%{$search}%");
                });
            })
            ->when($filters['building'] ?? null, fn ($query, string $building) => $query->where('building', $building))
            ->orderBy('building')
            ->orderBy('name')
            ->get()
            ->map(fn (Room $room): array => array_merge(Presenter::room($room), [
                'archived' => $room->trashed() || $room->archived_at !== null,
                'qr_image_url' => route('rooms.qr', ['token' => $room->qr_token]),
            ]))
            ->when($filters['status'] ?? null, fn ($collection, string $status) => $collection
                ->where('status', $status)
                ->values());

        $page = (int) $request->input('page', 1);
        $paginated = new LengthAwarePaginator(
            $rooms->forPage($page, $perPage)->values(),
            $rooms->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return Inertia::render('Admin/Rooms/Index', [
            'rooms' => $paginated,
            'filters' => $filters,
            'buildings' => Room::query()->withTrashed()->distinct()->orderBy('building')->pluck('building'),
            'summary' => $roomStatus->summary(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Rooms/Form', [
            'room' => null,
            'types' => Room::TYPES,
        ]);
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        $validated = $this->validateRoom($request);

        $room = Room::query()->create([
            ...$validated,
            'code' => Str::upper($validated['code']),
            'qr_token' => Str::random(48),
            'facilities' => $this->parseFacilities($request),
        ]);

        if ($request->hasFile('photo')) {
            $room->update(['photo_path' => $request->file('photo')->store('rooms', 'public')]);
        }

        $audit->record('room.created', "Room {$room->name} created.", $room);

        return redirect()->route('admin.rooms.index')
            ->with('success', 'Room created with a unique QR code.');
    }

    public function show(Room $room, RoomStatusService $roomStatus): Response
    {
        $room->load(['iotDevices']);

        return Inertia::render('Admin/Rooms/Show', [
            'room' => Presenter::room($room),
            'upcomingBookings' => Booking::query()
                ->with(['lecturer', 'classroom', 'course'])
                ->where('room_id', $room->id)
                ->whereDate('booking_date', '>=', now()->toDateString())
                ->whereIn('status', [BookingStatus::Scheduled->value, BookingStatus::InUse->value])
                ->orderBy('booking_date')
                ->orderBy('start_time')
                ->limit(15)
                ->get()
                ->map(fn (Booking $booking): array => Presenter::booking($booking, auth()->user())),
            'devices' => $room->iotDevices->map(fn ($device): array => [
                'id' => $device->id,
                'name' => $device->name,
                'device_uid' => $device->device_uid,
                'status' => $device->status,
                'last_seen_at' => $device->last_seen_at?->diffForHumans(),
            ]),
            'logs' => RoomStatusLog::query()
                ->where('room_id', $room->id)
                ->latest('id')
                ->limit(10)
                ->get()
                ->map(fn (RoomStatusLog $log): array => [
                    'id' => $log->id,
                    'status' => $log->status,
                    'previous_status' => $log->previous_status,
                    'source' => $log->source,
                    'created_at' => $log->created_at?->format('d M Y H:i'),
                ]),
        ]);
    }

    public function edit(Room $room): Response
    {
        return Inertia::render('Admin/Rooms/Form', [
            'room' => Presenter::room($room),
            'types' => Room::TYPES,
        ]);
    }

    public function update(Request $request, Room $room, AuditService $audit): RedirectResponse
    {
        $validated = $this->validateRoom($request, $room);

        $attributes = [
            ...$validated,
            'code' => Str::upper($validated['code']),
            'facilities' => $this->parseFacilities($request),
        ];

        if ($request->hasFile('photo')) {
            if ($room->photo_path) {
                Storage::disk('public')->delete($room->photo_path);
            }
            $attributes['photo_path'] = $request->file('photo')->store('rooms', 'public');
        }

        $room->update($attributes);
        $audit->record('room.updated', "Room {$room->name} updated.", $room);

        return redirect()->route('admin.rooms.index')->with('success', 'Room updated.');
    }

    public function archive(Request $request, Room $room, AuditService $audit): RedirectResponse
    {
        $futureBookings = Booking::query()
            ->where('room_id', $room->id)
            ->whereDate('booking_date', '>=', now()->toDateString())
            ->whereIn('status', [BookingStatus::Scheduled->value, BookingStatus::InUse->value])
            ->count();

        if ($futureBookings > 0) {
            return back()->with('error', 'This room has active or upcoming bookings. Cancel them before archiving.');
        }

        $room->update([
            'is_active' => false,
            'archived_at' => now(),
        ]);

        $audit->record('room.archived', "Room {$room->name} archived.", $room);

        return redirect()->route('admin.rooms.index')->with('success', 'Room archived.');
    }

    public function restore(Room $room, AuditService $audit): RedirectResponse
    {
        $room->restore();
        $room->update([
            'is_active' => true,
            'archived_at' => null,
        ]);

        $audit->record('room.restored', "Room {$room->name} restored.", $room);

        return redirect()->route('admin.rooms.index')->with('success', 'Room restored.');
    }

    public function destroy(Room $room, AuditService $audit): RedirectResponse
    {
        abort_if(
            Booking::query()->where('room_id', $room->id)->exists(),
            422,
            'Rooms with booking history cannot be deleted. Archive the room instead.'
        );

        if ($room->photo_path) {
            Storage::disk('public')->delete($room->photo_path);
        }

        $room->delete();
        $audit->record('room.deleted', "Room {$room->name} deleted.", $room);

        return redirect()->route('admin.rooms.index')->with('success', 'Room deleted.');
    }

    public function qr(Room $room): Response
    {
        return Inertia::render('Admin/Rooms/Qr', [
            'room' => Presenter::room($room),
        ]);
    }

    public function history(Request $request, Room $room): Response
    {
        $logs = RoomStatusLog::query()
            ->with(['booking', 'device'])
            ->where('room_id', $room->id)
            ->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (RoomStatusLog $log): array => [
                'id' => $log->id,
                'status' => $log->status,
                'previous_status' => $log->previous_status,
                'source' => $log->source,
                'booking' => $log->booking?->reference,
                'device' => $log->device?->name,
                'created_at' => $log->created_at?->format('d M Y H:i:s'),
            ]);

        return Inertia::render('Admin/Rooms/History', [
            'room' => Presenter::room($room),
            'logs' => $logs,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateRoom(Request $request, ?Room $room = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('rooms', 'code')->ignore($room?->id)],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(array_keys(Room::TYPES))],
            'building' => ['required', 'string', 'max:100'],
            'floor' => ['required', 'string', 'max:20'],
            'room_number' => ['required', 'string', 'max:30'],
            'capacity' => ['required', 'integer', 'min:1', 'max:2000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
            'photo' => ['nullable', 'image', 'max:8192'],
        ]);
    }

    private function parseFacilities(Request $request): array
    {
        $facilities = $request->input('facilities');

        if (is_array($facilities)) {
            return array_values(array_filter(array_map('trim', $facilities)));
        }

        return array_values(array_filter(array_map('trim', explode(',', (string) $facilities))));
    }
}
