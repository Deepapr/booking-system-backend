<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreServiceRequest;
use App\Models\Service;
use Illuminate\Http\JsonResponse;

class ServiceController extends Controller
{
    /**
     * Display all services for the organization
     */
    public function index(): JsonResponse
    {
        $user = auth()->user();

        $services = Service::where('organization_id', $user->organization_id)
            ->with('organization')
            ->get();

        return response()->json(['data' => $services]);
    }

    /**
     * Store a newly created service
     */
    public function store(StoreServiceRequest $request): JsonResponse
    {
        $user = auth()->user();

        $service = Service::create([
            'organization_id' => $user->organization_id,
            'name' => $request->name,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return response()->json([
            'message' => 'Service created successfully',
            'data' => $service->load('organization'),
        ], 201);
    }

    /**
     * Display the specified service
     */
    public function show(Service $service): JsonResponse
    {
        // Check organization isolation
        if ($service->organization_id !== auth()->user()->organization_id && auth()->user()->role->name !== 'super_admin') {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return response()->json(['data' => $service->load('organization')]);
    }

    /**
     * Update the specified service
     */
    public function update(StoreServiceRequest $request, Service $service): JsonResponse
    {
        // Check organization isolation
        if ($service->organization_id !== auth()->user()->organization_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $service->update($request->validated());

        return response()->json([
            'message' => 'Service updated successfully',
            'data' => $service->load('organization'),
        ]);
    }

    /**
     * Delete the specified service
     */
    public function destroy(Service $service): JsonResponse
    {
        // Check organization isolation
        if ($service->organization_id !== auth()->user()->organization_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $service->delete();

        return response()->json(['message' => 'Service deleted successfully']);
    }
}
