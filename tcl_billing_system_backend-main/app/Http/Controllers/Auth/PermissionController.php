<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Auth\Permission;
use App\Models\Auth\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use OpenApi\Attributes as OA;

class PermissionController extends Controller
{
    /**
     * Display a listing of permissions.
     */
    #[OA\Get(
        path: "/permissions",
        summary: "Get all permissions",
        description: "Retrieve all permissions with their associated roles. Requires permissions.view permission.",
        tags: ["Permissions"],
        security: [["bearerAuth" => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: "Permissions retrieved successfully",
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
    public function index()
    {
        $permissions = Permission::with('roles')->get();
        return response()->json([
            'success' => true,
            'data' => $permissions
        ]);
    }

    /**
     * Store a newly created permission.
     */
    #[OA\Post(
        path: "/permissions",
        summary: "Create a new permission",
        description: "Create a new permission. Requires permissions.create permission.",
        tags: ["Permissions"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["name", "slug"],
                properties: [
                    new OA\Property(property: "name", type: "string", example: "Export Reports", maxLength: 255),
                    new OA\Property(property: "slug", type: "string", example: "reports.export"),
                    new OA\Property(property: "module", type: "string", nullable: true, example: "reports", maxLength: 255),
                    new OA\Property(property: "description", type: "string", nullable: true, example: "Export reports to various formats"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Permission created successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Permission created successfully"),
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
            'name' => 'required|string|max:255',
            'slug' => 'required|string|unique:permissions,slug',
            'module' => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        $permission = Permission::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Permission created successfully',
            'data' => $permission
        ], 201);
    }

    /**
     * Display the specified permission.
     */
    #[OA\Get(
        path: "/permissions/{id}",
        summary: "Get a single permission",
        description: "Retrieve a specific permission by ID. Requires permissions.view permission.",
        tags: ["Permissions"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "Permission ID",
                schema: new OA\Schema(type: "integer", example: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Permission retrieved successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "data", type: "object"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 403, description: "Forbidden - Missing permission"),
            new OA\Response(response: 404, description: "Permission not found"),
        ]
    )]
    public function show(string $id)
    {
        $permission = Permission::with('roles')->findOrFail($id);
        return response()->json([
            'success' => true,
            'data' => $permission
        ]);
    }

    /**
     * Update the specified permission.
     */
    #[OA\Put(
        path: "/permissions/{id}",
        summary: "Update a permission",
        description: "Update an existing permission. Requires permissions.update permission.",
        tags: ["Permissions"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "Permission ID",
                schema: new OA\Schema(type: "integer", example: 1)
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "name", type: "string", example: "Create New User", maxLength: 255),
                    new OA\Property(property: "slug", type: "string", example: "users.create"),
                    new OA\Property(property: "module", type: "string", nullable: true, example: "user-management", maxLength: 255),
                    new OA\Property(property: "description", type: "string", nullable: true, example: "Create and register new users in the system"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Permission updated successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Permission updated successfully"),
                        new OA\Property(property: "data", type: "object"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 403, description: "Forbidden - Missing permission"),
            new OA\Response(response: 404, description: "Permission not found"),
            new OA\Response(response: 422, description: "Validation Error"),
        ]
    )]
    public function update(Request $request, string $id)
    {
        $permission = Permission::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'slug' => 'sometimes|required|string|unique:permissions,slug,' . $id,
            'module' => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        $permission->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Permission updated successfully',
            'data' => $permission
        ]);
    }

    /**
     * Remove the specified permission.
     */
    #[OA\Delete(
        path: "/permissions/{id}",
        summary: "Delete a permission",
        description: "Delete an existing permission. Requires permissions.delete permission.",
        tags: ["Permissions"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "Permission ID",
                schema: new OA\Schema(type: "integer", example: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Permission deleted successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Permission deleted successfully"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 403, description: "Forbidden - Missing permission"),
            new OA\Response(response: 404, description: "Permission not found"),
        ]
    )]
    public function destroy(string $id)
    {
        $permission = Permission::findOrFail($id);
        $permission->delete();

        return response()->json([
            'success' => true,
            'message' => 'Permission deleted successfully'
        ]);
    }

    /**
     * Assign permissions to a role.
     */
    #[OA\Post(
        path: "/roles/{roleId}/permissions",
        summary: "Assign permissions to a role",
        description: "Assign permissions to a role. This will replace all existing permissions. Requires permissions.assign permission.",
        tags: ["Permissions"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "roleId",
                in: "path",
                required: true,
                description: "Role ID",
                schema: new OA\Schema(type: "integer", example: 1)
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["permission_ids"],
                properties: [
                    new OA\Property(
                        property: "permission_ids",
                        type: "array",
                        items: new OA\Items(type: "integer", example: 1),
                        example: [1, 2, 3, 5, 8]
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Permissions assigned to role successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Permissions assigned to role successfully"),
                        new OA\Property(property: "data", type: "object"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 403, description: "Forbidden - Missing permission"),
            new OA\Response(response: 404, description: "Role not found"),
            new OA\Response(response: 422, description: "Validation Error"),
        ]
    )]
    public function assignToRole(Request $request, string $roleId)
    {
        $validated = $request->validate([
            'permission_ids' => 'required|array',
            'permission_ids.*' => 'exists:permissions,id'
        ]);

        $role = Role::findOrFail($roleId);
        $role->permissions()->sync($validated['permission_ids']);

        return response()->json([
            'success' => true,
            'message' => 'Permissions assigned to role successfully',
            'data' => $role->load('permissions')
        ]);
    }

    /**
     * Get permissions for a specific role.
     */
    #[OA\Get(
        path: "/roles/{roleId}/permissions",
        summary: "Get permissions for a role",
        description: "Retrieve all permissions assigned to a specific role. Requires permissions.view permission.",
        tags: ["Permissions"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "roleId",
                in: "path",
                required: true,
                description: "Role ID",
                schema: new OA\Schema(type: "integer", example: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Role permissions retrieved successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "data", type: "array", items: new OA\Items(type: "object")),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 403, description: "Forbidden - Missing permission"),
            new OA\Response(response: 404, description: "Role not found"),
        ]
    )]
    public function getRolePermissions(string $roleId)
    {
        $role = Role::with('permissions')->findOrFail($roleId);
        return response()->json([
            'success' => true,
            'data' => $role->permissions
        ]);
    }
}
