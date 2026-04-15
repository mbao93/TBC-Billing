<?php

namespace App\Http\Controllers;

use App\Models\ContentCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

class ContentCategoryController extends Controller
{
    #[OA\Get(
        path: "/content-categories",
        summary: "List content categories",
        description: "Retrieve content categories with optional filters. Requires content-categories.view permission.",
        tags: ["Content Categories"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "type", in: "query", required: false, schema: new OA\Schema(type: "string", enum: ["free", "subscription", "ppv", "advert"])),
            new OA\Parameter(name: "is_active", in: "query", required: false, schema: new OA\Schema(type: "boolean")),
        ],
        responses: [
            new OA\Response(response: 200, description: "Success"),
        ]
    )]
    public function index(Request $request)
    {
        $query = ContentCategory::query();

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        }

        return response()->json(['success' => true, 'data' => $query->orderBy('sort_order')->get()]);
    }

    #[OA\Post(
        path: "/content-categories",
        summary: "Create content category",
        description: "Create a content category. Requires content-categories.create permission.",
        tags: ["Content Categories"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["name", "type"],
                properties: [
                    new OA\Property(property: "name", type: "string", example: "Premium Videos"),
                    new OA\Property(property: "slug", type: "string", nullable: true, example: "premium-videos"),
                    new OA\Property(property: "description", type: "string", nullable: true),
                    new OA\Property(property: "type", type: "string", enum: ["free", "subscription", "ppv", "advert"], example: "ppv"),
                    new OA\Property(property: "is_active", type: "boolean", example: true),
                    new OA\Property(property: "sort_order", type: "integer", example: 0),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: "Created"),
        ]
    )]
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:content_categories,slug',
            'description' => 'nullable|string',
            'type' => 'required|in:free,subscription,ppv,advert',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        $category = ContentCategory::create($validated);

        return response()->json(['success' => true, 'data' => $category], 201);
    }

    #[OA\Get(
        path: "/content-categories/{id}",
        summary: "Get content category",
        description: "Retrieve a content category by ID. Requires content-categories.view permission.",
        tags: ["Content Categories"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer")),
        ],
        responses: [new OA\Response(response: 200, description: "Success")]
    )]
    public function show(string $id)
    {
        $category = ContentCategory::findOrFail($id);
        return response()->json(['success' => true, 'data' => $category]);
    }

    #[OA\Put(
        path: "/content-categories/{id}",
        summary: "Update content category",
        description: "Update a content category. Requires content-categories.update permission.",
        tags: ["Content Categories"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer")),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "name", type: "string"),
                    new OA\Property(property: "slug", type: "string"),
                    new OA\Property(property: "description", type: "string"),
                    new OA\Property(property: "type", type: "string", enum: ["free", "subscription", "ppv", "advert"]),
                    new OA\Property(property: "is_active", type: "boolean"),
                    new OA\Property(property: "sort_order", type: "integer"),
                ]
            )
        ),
        responses: [new OA\Response(response: 200, description: "Updated")]
    )]
    public function update(Request $request, string $id)
    {
        $category = ContentCategory::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'slug' => 'sometimes|required|string|max:255|unique:content_categories,slug,' . $category->id,
            'description' => 'nullable|string',
            'type' => 'sometimes|required|in:free,subscription,ppv,advert',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        if (isset($validated['name']) && empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        $category->update($validated);
        return response()->json(['success' => true, 'data' => $category]);
    }

    #[OA\Delete(
        path: "/content-categories/{id}",
        summary: "Delete content category",
        description: "Delete a content category. Requires content-categories.delete permission.",
        tags: ["Content Categories"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer")),
        ],
        responses: [new OA\Response(response: 200, description: "Deleted")]
    )]
    public function destroy(string $id)
    {
        $category = ContentCategory::findOrFail($id);
        $category->delete();

        return response()->json(['success' => true, 'message' => 'Content category deleted.']);
    }
}
