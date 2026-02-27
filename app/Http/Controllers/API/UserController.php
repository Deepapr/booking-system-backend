<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Models\User;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * Create organization admin (Super Admin only)
     */
    public function storeOrgAdmin(StoreUserRequest $request): JsonResponse
    {
        $request->merge(['role_id' => Role::where('name', 'org_admin')->first()->id]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'organization_id' => $request->organization_id,
            'role_id' => $request->role_id,
        ]);

        return response()->json([
            'message' => 'Org Admin created successfully',
            'data' => $user->load('role', 'organization'),
        ], 201);
    }

    /**
     * Create staff member (Org Admin only)
     */
    public function storeStaff(StoreUserRequest $request): JsonResponse
    {
        $user = auth()->user();

        // Staff must belong to the same organization
        $request->merge([
            'organization_id' => $user->organization_id,
            'role_id' => Role::where('name', 'staff')->first()->id,
        ]);

        $newStaff = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'organization_id' => $request->organization_id,
            'role_id' => $request->role_id,
        ]);

        return response()->json([
            'message' => 'Staff created successfully',
            'data' => $newStaff->load('role', 'organization'),
        ], 201);
    }

    /**
     * Get all users for organization (Org Admin only)
     */
    public function index(): JsonResponse
    {
        $user = auth()->user();

        $users = User::where('organization_id', $user->organization_id)
            ->with('role', 'organization')
            ->get();

        return response()->json(['data' => $users]);
    }

    /**
     * Display the specified user
     */
    public function show(User $user): JsonResponse
    {
        // Check organization isolation
        if ($user->organization_id !== auth()->user()->organization_id && auth()->user()->role->name !== 'super_admin') {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return response()->json(['data' => $user->load('role', 'organization')]);
    }
}
