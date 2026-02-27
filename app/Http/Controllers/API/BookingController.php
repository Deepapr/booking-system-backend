<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Requests\UpdateBookingStatusRequest;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;

class BookingController extends Controller
{
    /**
     * Display all bookings based on user role
     */
    public function index(): JsonResponse
    {
        $user = auth()->user();

        if ($user->role->name === 'super_admin') {
            $bookings = Booking::with(['organization', 'service', 'staff'])->get();
        } elseif ($user->role->name === 'org_admin') {
            // Org Admin sees all bookings in their organization
            $bookings = Booking::where('organization_id', $user->organization_id)
                ->with(['organization', 'service', 'staff'])
                ->get();
        } else {
            // Staff sees only their assigned bookings
            $bookings = Booking::where('staff_id', $user->id)
                ->where('organization_id', $user->organization_id)
                ->with(['organization', 'service', 'staff'])
                ->get();
        }

        return response()->json(['data' => $bookings]);
    }

    /**
     * Store a newly created booking (Org Admin only)
     */
    public function store(StoreBookingRequest $request): JsonResponse
    {
        $user = auth()->user();

        // Validate that service and staff belong to the same organization
        $service = \App\Models\Service::find($request->service_id);
        $staff = \App\Models\User::find($request->staff_id);

        if ($service->organization_id !== $user->organization_id) {
            return response()->json(['message' => 'Service does not belong to your organization'], 403);
        }

        if ($staff->organization_id !== $user->organization_id) {
            return response()->json(['message' => 'Staff does not belong to your organization'], 403);
        }

        $booking = Booking::create([
            'organization_id' => $user->organization_id,
            'service_id' => $request->service_id,
            'staff_id' => $request->staff_id,
            'booking_date' => $request->booking_date,
            'status' => $request->status ?? 'Pending',
        ]);

        return response()->json([
            'message' => 'Booking created successfully',
            'data' => $booking->load(['organization', 'service', 'staff']),
        ], 201);
    }

    /**
     * Display the specified booking
     */
    public function show(Booking $booking): JsonResponse
    {
        $user = auth()->user();

        // Check organization isolation
        if ($booking->organization_id !== $user->organization_id && $user->role->name !== 'super_admin') {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        // Staff can only view their own bookings
        if ($user->role->name === 'staff' && $booking->staff_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return response()->json(['data' => $booking->load(['organization', 'service', 'staff'])]);
    }

    /**
     * Update booking status
     */
    public function update(UpdateBookingStatusRequest $request, Booking $booking): JsonResponse
    {
        $user = auth()->user();

        // Check organization isolation
        if ($booking->organization_id !== $user->organization_id && $user->role->name !== 'super_admin') {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        // Staff can only update their own bookings
        if ($user->role->name === 'staff' && $booking->staff_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $booking->update(['status' => $request->status]);

        return response()->json([
            'message' => 'Booking updated successfully',
            'data' => $booking->load(['organization', 'service', 'staff']),
        ]);
    }

    /**
     * Delete the specified booking
     */
    public function destroy(Booking $booking): JsonResponse
    {
        $user = auth()->user();

        // Check organization isolation
        if ($booking->organization_id !== $user->organization_id && $user->role->name !== 'super_admin') {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $booking->delete();

        return response()->json(['message' => 'Booking deleted successfully']);
    }
}
