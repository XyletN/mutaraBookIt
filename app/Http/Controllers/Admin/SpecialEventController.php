<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Room;
use App\Models\SpecialEvent;
use App\Services\SpecialEventService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SpecialEventController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/SpecialEvents/Index', [
            'events' => SpecialEvent::query()
                ->with(['room', 'classroom', 'booking'])
                ->orderByDesc('event_date')
                ->orderByDesc('start_time')
                ->get()
                ->map(fn (SpecialEvent $event): array => [
                    'id' => $event->id,
                    'event_name' => $event->event_name,
                    'description' => $event->description,
                    'event_date' => $event->event_date->format('Y-m-d'),
                    'date_label' => $event->event_date->format('D, d M Y'),
                    'start_time' => substr($event->start_time, 0, 5),
                    'end_time' => substr($event->end_time, 0, 5),
                    'responsible_person' => $event->responsible_person,
                    'department' => $event->department,
                    'status' => $event->status,
                    'room' => $event->room?->name,
                    'room_id' => $event->room_id,
                    'class' => $event->classroom?->name,
                    'class_id' => $event->class_id,
                    'booking_reference' => $event->booking?->reference,
                    'booking_status' => $event->booking?->status->value,
                    'can_edit' => $event->booking?->status?->value === 'scheduled',
                ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/SpecialEvents/Form', [
            'event' => null,
            'rooms' => Room::query()->active()->orderBy('name')->get(['id', 'name', 'building', 'floor', 'capacity']),
            'classes' => Classroom::query()->where('is_active', true)->with('studyProgram:id,code,name')->orderBy('name')->get(['id', 'name', 'study_program_id']),
        ]);
    }

    public function store(Request $request, SpecialEventService $service): RedirectResponse
    {
        $service->create($request->user(), $this->validateEvent($request));

        return redirect()->route('admin.special-events.index')
            ->with('success', 'Special event scheduled.');
    }

    public function edit(SpecialEvent $specialEvent): Response
    {
        return Inertia::render('Admin/SpecialEvents/Form', [
            'event' => [
                'id' => $specialEvent->id,
                'event_name' => $specialEvent->event_name,
                'description' => $specialEvent->description,
                'room_id' => $specialEvent->room_id,
                'class_id' => $specialEvent->class_id,
                'event_date' => $specialEvent->event_date->format('Y-m-d'),
                'start_time' => substr($specialEvent->start_time, 0, 5),
                'end_time' => substr($specialEvent->end_time, 0, 5),
                'responsible_person' => $specialEvent->responsible_person,
                'department' => $specialEvent->department,
                'status' => $specialEvent->status,
                'booking_reference' => $specialEvent->booking?->reference,
            ],
            'rooms' => Room::query()->active()->orderBy('name')->get(['id', 'name', 'building', 'floor', 'capacity']),
            'classes' => Classroom::query()->where('is_active', true)->with('studyProgram:id,code,name')->orderBy('name')->get(['id', 'name', 'study_program_id']),
        ]);
    }

    public function update(Request $request, SpecialEvent $specialEvent, SpecialEventService $service): RedirectResponse
    {
        $service->update($request->user(), $specialEvent, $this->validateEvent($request));

        return redirect()->route('admin.special-events.index')
            ->with('success', 'Special event updated.');
    }

    public function cancel(Request $request, SpecialEvent $specialEvent, SpecialEventService $service): RedirectResponse
    {
        $reason = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ])['reason'];

        $service->cancel($request->user(), $specialEvent, $reason);

        return back()->with('success', 'Special event cancelled.');
    }

    public function destroy(SpecialEvent $specialEvent, SpecialEventService $service): RedirectResponse
    {
        if ($specialEvent->booking && $specialEvent->booking->status->value === 'scheduled') {
            $service->cancel(auth()->user(), $specialEvent, 'Special event removed by administrator.');
        }

        $specialEvent->delete();

        return redirect()->route('admin.special-events.index')->with('success', 'Special event removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateEvent(Request $request): array
    {
        return $request->validate([
            'event_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:3000'],
            'room_id' => ['required', 'exists:rooms,id'],
            'class_id' => ['nullable', 'exists:classes,id'],
            'event_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'responsible_person' => ['required', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
