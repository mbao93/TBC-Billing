<?php

namespace App\Http\Controllers;

use App\Models\PricingRule;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class PricingRuleController extends Controller
{
    #[OA\Get(
        path: "/pricing-rules",
        summary: "List pricing rules",
        description: "Retrieve pricing rules with optional filters. Requires pricing-rules.view permission.",
        tags: ["Pricing Rules"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "content_category_id", in: "query", required: false, schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "model", in: "query", required: false, schema: new OA\Schema(type: "string", enum: ["subscription", "ppv", "advert"])),
            new OA\Parameter(name: "is_active", in: "query", required: false, schema: new OA\Schema(type: "boolean")),
        ],
        responses: [new OA\Response(response: 200, description: "Success")]
    )]
    public function index(Request $request)
    {
        $query = PricingRule::with('contentCategory');

        if ($request->filled('content_category_id')) {
            $query->where('content_category_id', $request->content_category_id);
        }
        if ($request->filled('model')) {
            $query->where('model', $request->model);
        }
        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        }

        return response()->json(['success' => true, 'data' => $query->latest()->get()]);
    }

    #[OA\Post(
        path: "/pricing-rules",
        summary: "Create pricing rule",
        description: "Create a pricing rule. Requires pricing-rules.create permission.",
        tags: ["Pricing Rules"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["content_category_id", "model", "amount"],
                properties: [
                    new OA\Property(property: "content_category_id", type: "integer", example: 1),
                    new OA\Property(property: "model", type: "string", enum: ["subscription", "ppv", "advert"]),
                    new OA\Property(property: "amount", type: "number", example: 1000),
                    new OA\Property(property: "currency", type: "string", example: "TZS"),
                    new OA\Property(property: "duration_minutes", type: "integer", nullable: true, example: 60),
                    new OA\Property(property: "duration_days", type: "integer", nullable: true, example: 30),
                    new OA\Property(property: "description", type: "string", nullable: true),
                    new OA\Property(property: "is_active", type: "boolean", example: true),
                ]
            )
        ),
        responses: [new OA\Response(response: 201, description: "Created")]
    )]
    public function store(Request $request)
    {
        $validated = $request->validate([
            'content_category_id' => 'required|exists:content_categories,id',
            'model' => 'required|in:subscription,ppv,advert',
            'amount' => 'required|numeric|min:0.01',
            'currency' => 'nullable|string|size:3',
            'duration_minutes' => 'nullable|integer|min:1',
            'duration_days' => 'nullable|integer|min:1',
            'description' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $rule = PricingRule::create($validated);
        return response()->json(['success' => true, 'data' => $rule], 201);
    }

    #[OA\Get(
        path: "/pricing-rules/{id}",
        summary: "Get pricing rule",
        description: "Retrieve a pricing rule. Requires pricing-rules.view permission.",
        tags: ["Pricing Rules"],
        security: [["bearerAuth" => []]],
        parameters: [new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))],
        responses: [new OA\Response(response: 200, description: "Success")]
    )]
    public function show(string $id)
    {
        $rule = PricingRule::with('contentCategory')->findOrFail($id);
        return response()->json(['success' => true, 'data' => $rule]);
    }

    #[OA\Put(
        path: "/pricing-rules/{id}",
        summary: "Update pricing rule",
        description: "Update a pricing rule. Requires pricing-rules.update permission.",
        tags: ["Pricing Rules"],
        security: [["bearerAuth" => []]],
        parameters: [new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "content_category_id", type: "integer"),
                    new OA\Property(property: "model", type: "string", enum: ["subscription", "ppv", "advert"]),
                    new OA\Property(property: "amount", type: "number"),
                    new OA\Property(property: "currency", type: "string"),
                    new OA\Property(property: "duration_minutes", type: "integer"),
                    new OA\Property(property: "duration_days", type: "integer"),
                    new OA\Property(property: "description", type: "string"),
                    new OA\Property(property: "is_active", type: "boolean"),
                ]
            )
        ),
        responses: [new OA\Response(response: 200, description: "Updated")]
    )]
    public function update(Request $request, string $id)
    {
        $rule = PricingRule::findOrFail($id);

        $validated = $request->validate([
            'content_category_id' => 'sometimes|required|exists:content_categories,id',
            'model' => 'sometimes|required|in:subscription,ppv,advert',
            'amount' => 'sometimes|required|numeric|min:0.01',
            'currency' => 'nullable|string|size:3',
            'duration_minutes' => 'nullable|integer|min:1',
            'duration_days' => 'nullable|integer|min:1',
            'description' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $rule->update($validated);
        return response()->json(['success' => true, 'data' => $rule]);
    }

    #[OA\Delete(
        path: "/pricing-rules/{id}",
        summary: "Delete pricing rule",
        description: "Delete a pricing rule. Requires pricing-rules.delete permission.",
        tags: ["Pricing Rules"],
        security: [["bearerAuth" => []]],
        parameters: [new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))],
        responses: [new OA\Response(response: 200, description: "Deleted")]
    )]
    public function destroy(string $id)
    {
        $rule = PricingRule::findOrFail($id);
        $rule->delete();
        return response()->json(['success' => true, 'message' => 'Pricing rule deleted.']);
    }
}
