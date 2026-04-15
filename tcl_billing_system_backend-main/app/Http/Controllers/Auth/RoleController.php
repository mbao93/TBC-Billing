<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Auth\Role;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class RoleController extends Controller
{
    /**
     * Create a new role
     */
    #[OA\Post(
        path: "/roles",
        summary: "Create a new role",
        description: "Create a new role. Requires roles.create permission.",
        tags: ["Roles"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["name"],
                properties: [
                    new OA\Property(property: "name", type: "string", example: "Manager", maxLength: 255),
                    new OA\Property(property: "description", type: "string", nullable: true, example: "Manager role with management access"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Role created successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "message", type: "string", example: "Role created successfully"),
                        new OA\Property(property: "role", type: "object"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 403, description: "Forbidden - Missing permission"),
            new OA\Response(response: 422, description: "Validation Error"),
        ]
    )]
    public function create(Request $request)
    {
        // Validate input
        $validated = $request->validate([
            'name' => 'required|string|unique:roles,name|max:255',  // Role name must be unique
            'description' => 'nullable|string',  // Optional role description
        ]);

        // Create the role
        $role = Role::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,  // Default to null if no description provided
        ]);

        // Load permissions relationship
        $role->load('permissions');

        return response()->json([
            'message' => 'Role created successfully',
            'role' => $role
        ], 201);
    }

    /**
     * Get all roles
     */
    #[OA\Get(
        path: "/roles",
        summary: "Get all roles",
        description: "Retrieve all roles with their permissions. Requires roles.view permission.",
        tags: ["Roles"],
        security: [["bearerAuth" => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: "Roles retrieved successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "message", type: "string", example: "Role Retrieved Successfully"),
                        new OA\Property(property: "roles", type: "array", items: new OA\Items(type: "object")),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 403, description: "Forbidden - Missing permission"),
        ]
    )]
    public function index()
    {
        $roles = Role::with('permissions')->get();  // Get all roles with their permissions
        return response()->json([
            'message' => 'Role Retrieved Successfully',
            'roles' => $roles
        ]);
    }

    /**
     * Update a role
     */
    #[OA\Put(
        path: "/roles/{id}",
        summary: "Update a role",
        description: "Update an existing role. Requires roles.update permission.",
        tags: ["Roles"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "Role ID",
                schema: new OA\Schema(type: "integer", example: 1)
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["name"],
                properties: [
                    new OA\Property(property: "name", type: "string", example: "Senior Admin", maxLength: 255),
                    new OA\Property(property: "description", type: "string", nullable: true, example: "Senior administrator with extended privileges"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Role updated successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "message", type: "string", example: "Role updated successfully"),
                        new OA\Property(property: "role", type: "object"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 403, description: "Forbidden - Missing permission"),
            new OA\Response(response: 404, description: "Role not found"),
            new OA\Response(response: 422, description: "Validation Error"),
        ]
    )]
    public function update(Request $request, $id)
    {
        // Validate input
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,' . $id,  // Ensure name is unique, excluding current role
            'description' => 'nullable|string',
        ]);

        // Find the role by ID
        $role = Role::findOrFail($id);  // Find role or fail with 404

        // Update the role
        $role->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        // Load permissions relationship
        $role->load('permissions');

        return response()->json([
            'message' => 'Role updated successfully',
            'role' => $role
        ]);
    }

    /**
     * Delete a role
     */
    #[OA\Delete(
        path: "/roles/{id}",
        summary: "Delete a role",
        description: "Delete an existing role. Requires roles.delete permission.",
        tags: ["Roles"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "Role ID",
                schema: new OA\Schema(type: "integer", example: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Role deleted successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "message", type: "string", example: "Role deleted successfully"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 403, description: "Forbidden - Missing permission"),
            new OA\Response(response: 404, description: "Role not found"),
        ]
    )]
    public function destroy($id)
    {
        // Find the role by ID
        $role = Role::findOrFail($id);  // Find role or fail with 404

        // Delete the role
        $role->delete();

        return response()->json([
            'message' => 'Role deleted successfully'
        ]);
    }
}
