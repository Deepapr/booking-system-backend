<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrganizationRequest;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;

class OrganizationController extends Controller
{
     public function index()
    {
        return Organization::latest()->get();
    }

    // Create
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email',
            'phone' => 'nullable|string|max:20',
        ]);

        return Organization::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
        ]);
    }

    // Update
    public function update(Request $request, Organization $organization)
    {
        $organization->update($request->only([
            'name',
            'email',
            'phone',
            'is_active',
        ]));

        return $organization;
    }

    // Block / Unblock
    public function block(Request $request, Organization $organization)
    {
        $organization->update([
            'is_blocked' => $request->is_blocked,
        ]);

        return response()->json([
            'message' => 'Organization block status updated',
            'organization' => $organization
        ]);
    }

    // Delete
    public function destroy(Organization $organization)
    {
        $organization->delete();

        return response()->json([
            'message' => 'Organization deleted'
        ]);
    }
}
