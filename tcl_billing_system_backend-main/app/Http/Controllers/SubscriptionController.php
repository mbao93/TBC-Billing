<?php

namespace App\Http\Controllers;

use App\Models\BillingProfile;
use App\Models\Subscription;
use App\Models\SubscriptionType;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class SubscriptionController extends Controller
{
    #[OA\Get(
        path: "/subscriptions",
        summary: "List subscriptions",
        description: "Retrieve all subscriptions with optional filtering. Requires subscriptions.view permission.",
        tags: ["Subscriptions"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "user_id", in: "query", required: false, schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "billing_profile_id", in: "query", required: false, schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "status", in: "query", required: false, schema: new OA\Schema(type: "string", enum: ["active", "expired", "cancelled"])),
        ],
        responses: [
            new OA\Response(response: 200, description: "Success", content: new OA\JsonContent(properties: [
                new OA\Property(property: "success", type: "boolean", example: true),
                new OA\Property(property: "data", type: "array", items: new OA\Items(type: "object")),
            ])),
        ]
    )]
    public function index(Request $request)
    {
        $query = Subscription::with(['user', 'billingProfile', 'subscriptionType', 'payment']);

        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        if ($request->has('billing_profile_id')) {
            $query->where('billing_profile_id', $request->billing_profile_id);
        }
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $subscriptions = $query->latest()->get();

        return response()->json(['success' => true, 'data' => $subscriptions]);
    }

    #[OA\Post(
        path: "/subscriptions",
        summary: "Create subscription",
        description: "Create a subscription manually. Requires subscriptions.create permission.",
        tags: ["Subscriptions"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["user_id", "billing_profile_id", "subscription_type_id"],
                properties: [
                    new OA\Property(property: "user_id", type: "integer", example: 6),
                    new OA\Property(property: "billing_profile_id", type: "integer", example: 1),
                    new OA\Property(property: "subscription_type_id", type: "integer", example: 2),
                    new OA\Property(property: "payment_id", type: "integer", nullable: true, example: 1),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: "Created", content: new OA\JsonContent(properties: [
                new OA\Property(property: "success", type: "boolean", example: true),
                new OA\Property(property: "message", type: "string"),
                new OA\Property(property: "data", type: "object"),
            ])),
            new OA\Response(response: 422, description: "Validation error"),
        ]
    )]
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'billing_profile_id' => 'required|exists:billing_profiles,id',
            'subscription_type_id' => 'required|exists:subscription_types,id',
            'payment_id' => 'nullable|exists:payments,id',
        ]);

        $profile = BillingProfile::findOrFail($validated['billing_profile_id']);
        if ((int) $profile->user_id !== (int) $validated['user_id']) {
            return response()->json(['success' => false, 'message' => 'Billing profile does not belong to user.'], 422);
        }

        $type = SubscriptionType::findOrFail($validated['subscription_type_id']);
        if (!$type->duration_days) {
            return response()->json(['success' => false, 'message' => 'Subscription type has no duration.'], 422);
        }

        $start = now();
        $end = now()->addDays($type->duration_days);

        $subscription = Subscription::create([
            'user_id' => $validated['user_id'],
            'billing_profile_id' => $validated['billing_profile_id'],
            'subscription_type_id' => $type->id,
            'payment_id' => $validated['payment_id'] ?? null,
            'status' => 'active',
            'start_date' => $start,
            'end_date' => $end,
        ]);

        $subscription->load(['user', 'billingProfile', 'subscriptionType', 'payment']);

        return response()->json([
            'success' => true,
            'message' => 'Subscription created successfully.',
            'data' => $subscription,
        ], 201);
    }

    #[OA\Get(
        path: "/subscriptions/{id}",
        summary: "Get subscription",
        description: "Retrieve a subscription by ID. Requires subscriptions.view permission.",
        tags: ["Subscriptions"],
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
        $subscription = Subscription::with(['user', 'billingProfile', 'subscriptionType', 'payment'])->findOrFail($id);

        return response()->json(['success' => true, 'data' => $subscription]);
    }
}
