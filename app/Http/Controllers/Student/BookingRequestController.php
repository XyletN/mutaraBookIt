<?php

namespace App\Http\Controllers\Student;

use App\Enums\BookingRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStudentBookingRequest;
use App\Models\BookingRequest;
use App\Services\StudentBookingService;
use App\Support\Presenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BookingRequestController extends Controller
{
    public function store(
        StoreStudentBookingRequest $request,
        StudentBookingService $service
    ): RedirectResponse {
        $bookingRequest = $service->submit($request->user(), $request->validated());

        if ($bookingRequest->status === BookingRequestStatus::Confirmed) {
            return redirect()->route('student.requests.show', $bookingRequest)
                ->with('success', 'Your group reached the threshold. The room is now confirmed.');
        }

        if ($bookingRequest->status === BookingRequestStatus::Cancelled) {
            return redirect()->route('student.dashboard')
                ->with('error', $bookingRequest->failure_reason ?? 'The group request could not be confirmed.');
        }

        return redirect()->route('student.requests.show', $bookingRequest)
            ->with('success', 'Request submitted. Progress is private to your group.');
    }

    public function show(Request $request, BookingRequest $bookingRequest): Response
    {
        $this->authorize('view', $bookingRequest);

        return Inertia::render('Student/Requests/Show', [
            'bookingRequest' => Presenter::bookingRequest($bookingRequest, $request->user()),
        ]);
    }

    public function withdraw(
        Request $request,
        BookingRequest $bookingRequest,
        StudentBookingService $service
    ): RedirectResponse {
        $this->authorize('withdraw', $bookingRequest);

        $service->withdraw($request->user(), $bookingRequest);

        return redirect()->route('student.dashboard')
            ->with('success', 'You withdrew from the group request.');
    }
}
