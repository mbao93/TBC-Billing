<?php

namespace App\Http\Controllers;

use App\Models\BillingProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;
use OpenApi\Attributes as OA;

class BillingProfileController extends Controller
{
    #[OA\Get(
        path: "/billing-profiles",
        summary: "List all billing profiles",
        description: "Retrieve all billing profiles with optional filtering. Requires billing-profiles.view permission.",
        tags: ["Billing Profiles"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "user_id", in: "query", required: false, schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "status", in: "query", required: false, schema: new OA\Schema(type: "string", enum: ["active", "expired", "suspended"])),
        ],
        responses: [
            new OA\Response(response: 200, description: "Success", content: new OA\JsonContent(properties: [
                new OA\Property(property: "success", type: "boolean", example: true),
                new OA\Property(property: "data", type: "array", items: new OA\Items(type: "object")),
            ])),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 403, description: "Forbidden"),
        ]
    )]
    public function index(Request $request)
    {
        $query = BillingProfile::with('user');

        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $profiles = $query->latest()->get();

        return response()->json(['success' => true, 'data' => $profiles]);
    }

    #[OA\Post(
        path: "/billing-profiles",
        summary: "Create a billing profile",
        description: "Create a new billing profile for a user. One profile per user. Requires billing-profiles.create permission.",
        tags: ["Billing Profiles"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["user_id"],
                properties: [
                    new OA\Property(property: "user_id", type: "integer", example: 1),
                    new OA\Property(property: "phone_number", type: "string", nullable: true, example: "+255712345678"),
                    new OA\Property(property: "email", type: "string", nullable: true, example: "user@example.com"),
                    new OA\Property(property: "status", type: "string", enum: ["active", "expired", "suspended"], example: "active"),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: "Created", content: new OA\JsonContent(properties: [
                new OA\Property(property: "success", type: "boolean", example: true),
                new OA\Property(property: "message", type: "string"),
                new OA\Property(property: "data", type: "object"),
            ])),
            new OA\Response(response: 422, description: "Validation error or user already has profile"),
        ]
    )]
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'phone_number' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'status' => 'nullable|in:active,expired,suspended',
        ]);

        $exists = BillingProfile::where('user_id', $validated['user_id'])->first();
        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'User already has a billing profile.',
            ], 422);
        }

        $validated['status'] = $validated['status'] ?? 'active';
        $profile = BillingProfile::create($validated);
        $profile->load('user');

        return response()->json([
            'success' => true,
            'message' => 'Billing profile created successfully.',
            'data' => $profile,
        ], 201);
    }

    #[OA\Get(
        path: "/billing-profiles/{id}",
        summary: "Get billing profile",
        description: "Retrieve a billing profile by ID. Requires billing-profiles.view permission.",
        tags: ["Billing Profiles"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer")),
        ],
        responses: [
            new OA\Response(response: 200, description: "Success", content: new OA\JsonContent(properties: [
                new OA\Property(property: "success", type: "boolean", example: true),
                new OA\Property(property: "data", type: "object"),
            ])),
            new OA\Response(response: 404, description: "Not found"),
        ]
    )]
    public function show(string $id)
    {
        $profile = BillingProfile::with(['user', 'payments', 'subscriptions'])->findOrFail($id);

        return response()->json(['success' => true, 'data' => $profile]);
    }

    #[OA\Put(
        path: "/billing-profiles/{id}",
        summary: "Update billing profile",
        description: "Update a billing profile. Requires billing-profiles.update permission.",
        tags: ["Billing Profiles"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer")),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "phone_number", type: "string", nullable: true),
                    new OA\Property(property: "email", type: "string", nullable: true),
                    new OA\Property(property: "status", type: "string", enum: ["active", "expired", "suspended"]),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Updated", content: new OA\JsonContent(properties: [
                new OA\Property(property: "success", type: "boolean", example: true),
                new OA\Property(property: "message", type: "string"),
                new OA\Property(property: "data", type: "object"),
            ])),
            new OA\Response(response: 422, description: "Validation error"),
        ]
    )]
    public function update(Request $request, string $id)
    {
        $profile = BillingProfile::findOrFail($id);

        $validated = $request->validate([
            'phone_number' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'status' => 'nullable|in:active,expired,suspended',
        ]);

        $profile->update($validated);
        $profile->load('user');

        return response()->json([
            'success' => true,
            'message' => 'Billing profile updated successfully.',
            'data' => $profile,
        ]);
    }
}
