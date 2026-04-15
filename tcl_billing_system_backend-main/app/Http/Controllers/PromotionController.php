<?php

namespace App\Http\Controllers;

use App\Models\Promotion;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class PromotionController extends Controller
{
    #[OA\Get(
        path: "/promotions",
        summary: "List promotions",
        description: "Retrieve promotions. Requires promotions.view permission.",
        tags: ["Promotions"],
        security: [["bearerAuth" => []]],
        responses: [new OA\Response(response: 200, description: "Success")]
    )]
    public function index()
    {
        return response()->json(['success' => true, 'data' => Promotion::latest()->get()]);
    }

    #[OA\Post(
        path: "/promotions",
        summary: "Create promotion",
        description: "Create a promotion code. Requires promotions.create permission.",
        tags: ["Promotions"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["code", "type"],
                properties: [
                    new OA\Property(property: "code", type: "string", example: "PROMO10"),
                    new OA\Property(property: "type", type: "string", enum: ["discount", "free_trial"]),
                    new OA\Property(property: "value", type: "number", nullable: true),
                    new OA\Property(property: "valid_from", type: "string", format: "date", nullable: true),
                    new OA\Property(property: "valid_until", type: "string", format: "date", nullable: true),
                    new OA\Property(property: "usage_limit", type: "integer", nullable: true),
                    new OA\Property(property: "is_active", type: "boolean", example: true),
                ]
            )
        ),
        responses: [new OA\Response(response: 201, description: "Created")]
    )]
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:promotions,code',
            'type' => 'required|in:discount,free_trial',
            'value' => 'nullable|numeric|min:0',
            'valid_from' => 'nullable|date',
            'valid_until' => 'nullable|date|after_or_equal:valid_from',
            'usage_limit' => 'nullable|integer|min:1',
            'is_active' => 'nullable|boolean',
        ]);

        $promotion = Promotion::create($validated);
        return response()->json(['success' => true, 'data' => $promotion], 201);
    }

    #[OA\Get(
        path: "/promotions/{id}",
        summary: "Get promotion",
        description: "Retrieve a promotion by ID. Requires promotions.view permission.",
        tags: ["Promotions"],
        security: [["bearerAuth" => []]],
        parameters: [new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))],
        responses: [new OA\Response(response: 200, description: "Success")]
    )]
    public function show(string $id)
    {
        $promotion = Promotion::findOrFail($id);
        return response()->json(['success' => true, 'data' => $promotion]);
    }

    #[OA\Put(
        path: "/promotions/{id}",
        summary: "Update promotion",
        description: "Update a promotion. Requires promotions.update permission.",
        tags: ["Promotions"],
        security: [["bearerAuth" => []]],
        parameters: [new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "code", type: "string"),
                    new OA\Property(property: "type", type: "string", enum: ["discount", "free_trial"]),
                    new OA\Property(property: "value", type: "number"),
                    new OA\Property(property: "valid_from", type: "string", format: "date"),
                    new OA\Property(property: "valid_until", type: "string", format: "date"),
                    new OA\Property(property: "usage_limit", type: "integer"),
                    new OA\Property(property: "is_active", type: "boolean"),
                ]
            )
        ),
        responses: [new OA\Response(response: 200, description: "Updated")]
    )]
    public function update(Request $request, string $id)
    {
        $promotion = Promotion::findOrFail($id);
        $validated = $request->validate([
            'code' => 'sometimes|required|string|max:50|unique:promotions,code,' . $promotion->id,
            'type' => 'sometimes|required|in:discount,free_trial',
            'value' => 'nullable|numeric|min:0',
            'valid_from' => 'nullable|date',
            'valid_until' => 'nullable|date|after_or_equal:valid_from',
            'usage_limit' => 'nullable|integer|min:1',
            'is_active' => 'nullable|boolean',
        ]);

        $promotion->update($validated);
        return response()->json(['success' => true, 'data' => $promotion]);
    }

    #[OA\Delete(
        path: "/promotions/{id}",
        summary: "Delete promotion",
        description: "Delete a promotion. Requires promotions.delete permission.",
        tags: ["Promotions"],
        security: [["bearerAuth" => []]],
        parameters: [new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))],
        responses: [new OA\Response(response: 200, description: "Deleted")]
    )]
    public function destroy(string $id)
    {
        $promotion = Promotion::findOrFail($id);
        $promotion->delete();
        return response()->json(['success' => true, 'message' => 'Promotion deleted.']);
    }
}
