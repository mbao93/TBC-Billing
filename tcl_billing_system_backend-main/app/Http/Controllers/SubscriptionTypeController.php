<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionType;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

class SubscriptionTypeController extends Controller
{
    /**
     * Display a listing of subscription types.
     */
    #[OA\Get(
        path: "/subscription-types",
        summary: "Get all subscription types",
        description: "Retrieve all subscription types. Requires subscription-types.view permission.",
        tags: ["Subscription Types"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "active",
                in: "query",
                required: false,
                description: "Filter by active status",
                schema: new OA\Schema(type: "boolean", example: true)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Subscription types retrieved successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "data", type: "array", items: new OA\Items(type: "object")),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 403, description: "Forbidden - Missing permission"),
        ]
    )]
    public function index(Request $request)
    {
        $query = SubscriptionType::query();

        // Filter by active status if provided
        if ($request->has('active')) {
            $query->where('is_active', filter_var($request->active, FILTER_VALIDATE_BOOLEAN));
        }

        $subscriptionTypes = $query->ordered()->get();

        return response()->json([
            'success' => true,
            'data' => $subscriptionTypes
        ]);
    }

    /**
     * Store a newly created subscription type.
     */
    #[OA\Post(
        path: "/subscription-types",
        summary: "Create a new subscription type",
        description: "Create a new subscription type. Requires subscription-types.create permission.",
        tags: ["Subscription Types"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["name", "price", "billing_cycle"],
                properties: [
                    new OA\Property(property: "name", type: "string", example: "Premium Plan"),
                    new OA\Property(property: "slug", type: "string", nullable: true, example: "premium-plan"),
                    new OA\Property(property: "description", type: "string", nullable: true, example: "Premium subscription with advanced features"),
                    new OA\Property(property: "price", type: "number", format: "float", example: 99.99),
                    new OA\Property(property: "billing_cycle", type: "string", enum: ["weekly", "monthly", "quarterly", "yearly"], example: "monthly"),
                    new OA\Property(property: "duration_days", type: "integer", nullable: true, example: 30),
                    new OA\Property(property: "features", type: "array", items: new OA\Items(type: "string"), example: ["Feature 1", "Feature 2"]),
                    new OA\Property(property: "max_users", type: "integer", nullable: true, example: 10),
                    new OA\Property(property: "max_properties", type: "integer", nullable: true, example: 50),
                    new OA\Property(property: "is_active", type: "boolean", example: true),
                    new OA\Property(property: "sort_order", type: "integer", example: 1),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Subscription type created successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Subscription type created successfully"),
                        new OA\Property(property: "data", type: "object"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 403, description: "Forbidden - Missing permission"),
            new OA\Response(response: 422, description: "Validation Error"),
        ]
    )]
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:subscription_types,name',
            'slug' => 'nullable|string|max:255|unique:subscription_types,slug',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'billing_cycle' => 'required|in:weekly,monthly,quarterly,yearly',
            'duration_days' => 'nullable|integer|min:1',
            'features' => 'nullable|array',
            'features.*' => 'string',
            'max_users' => 'nullable|integer|min:1',
            'max_properties' => 'nullable|integer|min:1',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        // Generate slug if not provided
        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        $subscriptionType = SubscriptionType::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Subscription type created successfully',
            'data' => $subscriptionType
        ], 201);
    }

    /**
     * Display the specified subscription type.
     */
    #[OA\Get(
        path: "/subscription-types/{id}",
        summary: "Get a single subscription type",
        description: "Retrieve a specific subscription type by ID. Requires subscription-types.view permission.",
        tags: ["Subscription Types"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "Subscription Type ID",
                schema: new OA\Schema(type: "integer", example: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Subscription type retrieved successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "data", type: "object"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 403, description: "Forbidden - Missing permission"),
            new OA\Response(response: 404, description: "Subscription type not found"),
        ]
    )]
    public function show(string $id)
    {
        $subscriptionType = SubscriptionType::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $subscriptionType
        ]);
    }

    /**
     * Update the specified subscription type.
     */
    #[OA\Put(
        path: "/subscription-types/{id}",
        summary: "Update a subscription type",
        description: "Update an existing subscription type. Requires subscription-types.update permission.",
        tags: ["Subscription Types"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "Subscription Type ID",
                schema: new OA\Schema(type: "integer", example: 1)
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "name", type: "string", example: "Premium Plan Updated"),
                    new OA\Property(property: "slug", type: "string", nullable: true, example: "premium-plan-updated"),
                    new OA\Property(property: "description", type: "string", nullable: true),
                    new OA\Property(property: "price", type: "number", format: "float", example: 129.99),
                    new OA\Property(property: "billing_cycle", type: "string", enum: ["weekly", "monthly", "quarterly", "yearly"]),
                    new OA\Property(property: "duration_days", type: "integer", nullable: true),
                    new OA\Property(property: "features", type: "array", items: new OA\Items(type: "string")),
                    new OA\Property(property: "max_users", type: "integer", nullable: true),
                    new OA\Property(property: "max_properties", type: "integer", nullable: true),
                    new OA\Property(property: "is_active", type: "boolean"),
                    new OA\Property(property: "sort_order", type: "integer"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Subscription type updated successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Subscription type updated successfully"),
                        new OA\Property(property: "data", type: "object"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 403, description: "Forbidden - Missing permission"),
            new OA\Response(response: 404, description: "Subscription type not found"),
            new OA\Response(response: 422, description: "Validation Error"),
        ]
    )]
    public function update(Request $request, string $id)
    {
        $subscriptionType = SubscriptionType::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255|unique:subscription_types,name,' . $id,
            'slug' => 'sometimes|nullable|string|max:255|unique:subscription_types,slug,' . $id,
            'description' => 'nullable|string',
            'price' => 'sometimes|required|numeric|min:0',
            'billing_cycle' => 'sometimes|required|in:monthly,quarterly,yearly',
            'duration_days' => 'nullable|integer|min:1',
            'features' => 'nullable|array',
            'features.*' => 'string',
            'max_users' => 'nullable|integer|min:1',
            'max_properties' => 'nullable|integer|min:1',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        // Generate slug if name is updated and slug is not provided
        if (isset($validated['name']) && empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        $subscriptionType->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Subscription type updated successfully',
            'data' => $subscriptionType->fresh()
        ]);
    }

    /**
     * Remove the specified subscription type.
     */
    #[OA\Delete(
        path: "/subscription-types/{id}",
        summary: "Delete a subscription type",
        description: "Delete (soft delete) an existing subscription type. Requires subscription-types.delete permission.",
        tags: ["Subscription Types"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "Subscription Type ID",
                schema: new OA\Schema(type: "integer", example: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Subscription type deleted successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Subscription type deleted successfully"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 403, description: "Forbidden - Missing permission"),
            new OA\Response(response: 404, description: "Subscription type not found"),
        ]
    )]
    public function destroy(string $id)
    {
        $subscriptionType = SubscriptionType::findOrFail($id);
        $subscriptionType->delete();

        return response()->json([
            'success' => true,
            'message' => 'Subscription type deleted successfully'
        ]);
    }
}
