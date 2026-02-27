<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    /**
     * Get dashboard data
     */
    public function index(): JsonResponse
    {
        $user = auth()->user();
        $query = Booking::query();

        // Apply organization filter for non-super admins
        if ($user->role->name !== 'super_admin') {
            $query->where('organization_id', $user->organization_id);
        }

        // Staff only sees their bookings
        if ($user->role->name === 'staff') {
            $query->where('staff_id', $user->id);
        }

        $totalBookings = $query->count();
        $pendingCount = (clone $query)->where('status', 'Pending')->count();
        $approvedCount = (clone $query)->where('status', 'Approved')->count();
        $completedCount = (clone $query)->where('status', 'Completed')->count();
        $cancelledCount = (clone $query)->where('status', 'Cancelled')->count();

        $statusChart = [
            'Pending' => $pendingCount,
            'Approved' => $approvedCount,
            'Completed' => $completedCount,
            'Cancelled' => $cancelledCount,
        ];

        return response()->json([
            'data' => [
                'total_bookings' => $totalBookings,
                'pending_count' => $pendingCount,
                'completed_count' => $completedCount,
                'status_chart' => $statusChart,
            ],
        ]);
    }
}
