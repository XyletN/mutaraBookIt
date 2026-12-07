<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckInRequest;
use App\Http\Requests\StoreLecturerBookingRequest;
use App\Models\Booking;
use App\Models\Room;
use App\Services\BookingService;
use App\Support\Presenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function store(StoreLecturerBookingRequest $request, BookingService $service): RedirectResponse
    {
        $booking = $service->createLecturerBooking($request->user(), $request->validated());

        return redirect()->route('lecturer.bookings.show', $booking)
            ->with('success', "Booking {$booking->reference} confirmed.");
    }

    public function show(Request $request, Booking $booking): Response
    {
        $this->authorize('view', $booking);

        return Inertia::render('Lecturer/Bookings/Show', [
            'booking' => Presenter::booking($booking, $request->user()),
        ]);
    }

    public function checkIn(CheckInRequest $request, Booking $booking, BookingService $service): RedirectResponse
    {
        $this->authorize('checkIn', $booking);

        $room = Room::query()->findOrFail($request->integer('room_id'));

        try {
            $service->checkIn($booking, $request->user(), $room, $request->input('qr_token'));
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('success', 'Check-in successful. The room is now marked IN USE.');
    }

    public function cancel(Request $request, Booking $booking, BookingService $service): RedirectResponse
    {
        $this->authorize('cancel', $booking);

        $reason = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ])['reason'];

        $service->cancel($booking, $request->user(), $reason);

        return back()->with('success', 'Booking cancelled and participants notified.');
    }
}
