<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use OpenApi\Attributes as OA;

class UserController extends Controller
{
    /**
     * Display a listing of users.
     */
    #[OA\Get(
        path: "/users",
        summary: "Get all users",
        description: "Retrieve all users with their roles. Requires users.view permission.",
        tags: ["Users"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "employment_status",
                in: "query",
                required: false,
                description: "Filter by employment status",
                schema: new OA\Schema(type: "string", enum: ["active", "inactive", "suspended"], example: "active")
            ),
            new OA\Parameter(
                name: "department",
                in: "query",
                required: false,
                description: "Filter by department",
                schema: new OA\Schema(type: "string", example: "Finance")
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Users retrieved successfully",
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
        $query = User::with('roles');

        // Filter by employment status
        if ($request->has('employment_status')) {
            $query->where('employment_status', $request->employment_status);
        }

        // Filter by department
        if ($request->has('department')) {
            $query->where('department', $request->department);
        }

        $users = $query->latest()->get();

        return response()->json([
            'success' => true,
            'data' => $users
        ]);
    }

    /**
     * Display the specified user.
     */
    #[OA\Get(
        path: "/users/{id}",
        summary: "Get a single user",
        description: "Retrieve a specific user by ID with roles and permissions. Requires users.view permission.",
        tags: ["Users"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "User ID",
                schema: new OA\Schema(type: "integer", example: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "User retrieved successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "data", type: "object"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 403, description: "Forbidden - Missing permission"),
            new OA\Response(response: 404, description: "User not found"),
        ]
    )]
    public function show(string $id)
    {
        $user = User::with(['roles.permissions'])->findOrFail($id);
        $user->permissions = $user->permissions();

        return response()->json([
            'success' => true,
            'data' => $user
        ]);
    }

    /**
     * Update the specified user.
     */
    #[OA\Put(
        path: "/users/{id}",
        summary: "Update a user",
        description: "Update an existing user's information. Requires users.update permission.",
        tags: ["Users"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "User ID",
                schema: new OA\Schema(type: "integer", example: 1)
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "full_name", type: "string", example: "John Doe Updated"),
                    new OA\Property(property: "email", type: "string", format: "email", example: "john.updated@example.com"),
                    new OA\Property(property: "position", type: "string", example: "Senior Finance Officer"),
                    new OA\Property(property: "department", type: "string", example: "Finance"),
                    new OA\Property(property: "government_agency", type: "string", example: "Ministry of Finance"),
                    new OA\Property(property: "phone_number", type: "string", example: "+255712345678"),
                    new OA\Property(property: "office_location", type: "string", example: "Dar es Salaam"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "User updated successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "User updated successfully"),
                        new OA\Property(property: "data", type: "object"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 403, description: "Forbidden - Missing permission"),
            new OA\Response(response: 404, description: "User not found"),
            new OA\Response(response: 422, description: "Validation Error"),
        ]
    )]
    public function update(Request $request, string $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'full_name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|email|unique:users,email,' . $id,
            'staff_id' => 'sometimes|required|string|unique:users,staff_id,' . $id,
            'position' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:255',
            'government_agency' => 'nullable|string|max:255',
            'national_id' => 'nullable|string|unique:users,national_id,' . $id,
            'office_location' => 'nullable|string|max:255',
            'phone_number' => 'nullable|string|max:20',
            'emergency_contact' => 'nullable|string|max:20',
            'hire_date' => 'nullable|date',
            'employment_status' => 'nullable|in:active,inactive,suspended',
        ]);

        $user->update($validated);
        $user->load('roles');

        return response()->json([
            'success' => true,
            'message' => 'User updated successfully',
            'data' => $user
        ]);
    }

    /**
     * Remove the specified user.
     */
    #[OA\Delete(
        path: "/users/{id}",
        summary: "Delete a user",
        description: "Delete an existing user. Requires users.delete permission.",
        tags: ["Users"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "User ID",
                schema: new OA\Schema(type: "integer", example: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "User deleted successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "User deleted successfully"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 403, description: "Forbidden - Missing permission"),
            new OA\Response(response: 404, description: "User not found"),
        ]
    )]
    public function destroy(string $id)
    {
        $user = User::findOrFail($id);
        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully'
        ]);
    }

    /**
     * Activate a user.
     */
    #[OA\Post(
        path: "/users/{id}/activate",
        summary: "Activate a user",
        description: "Activate a user by setting employment_status to 'active'. Requires users.update permission.",
        tags: ["Users"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "User ID",
                schema: new OA\Schema(type: "integer", example: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "User activated successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "User activated successfully"),
                        new OA\Property(property: "data", type: "object"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 403, description: "Forbidden - Missing permission"),
            new OA\Response(response: 404, description: "User not found"),
        ]
    )]
    public function activate(string $id)
    {
        $user = User::findOrFail($id);
        $user->update(['employment_status' => 'active']);
        $user->load('roles');

        return response()->json([
            'success' => true,
            'message' => 'User activated successfully',
            'data' => $user
        ]);
    }

    /**
     * Deactivate a user.
     */
    #[OA\Post(
        path: "/users/{id}/deactivate",
        summary: "Deactivate a user",
        description: "Deactivate a user by setting employment_status to 'inactive'. Requires users.update permission.",
        tags: ["Users"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "User ID",
                schema: new OA\Schema(type: "integer", example: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "User deactivated successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "User deactivated successfully"),
                        new OA\Property(property: "data", type: "object"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 403, description: "Forbidden - Missing permission"),
            new OA\Response(response: 404, description: "User not found"),
        ]
    )]
    public function deactivate(string $id)
    {
        $user = User::findOrFail($id);
        $user->update(['employment_status' => 'inactive']);
        $user->load('roles');

        return response()->json([
            'success' => true,
            'message' => 'User deactivated successfully',
            'data' => $user
        ]);
    }

    /**
     * Reset user password.
     */
    #[OA\Post(
        path: "/users/{id}/reset-password",
        summary: "Reset user password",
        description: "Reset a user's password to default password (billing12345). Requires users.update permission.",
        tags: ["Users"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "User ID",
                schema: new OA\Schema(type: "integer", example: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Password reset successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Password reset successfully. Default password: billing12345"),
                        new OA\Property(property: "data", type: "object"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 403, description: "Forbidden - Missing permission"),
            new OA\Response(response: 404, description: "User not found"),
        ]
    )]
    public function resetPassword(string $id)
    {
        $user = User::findOrFail($id);

        // Default password: billing12345
        $defaultPassword = 'billing12345';
        $user->update([
            'password' => Hash::make($defaultPassword)
        ]);

        $user->load('roles');

        return response()->json([
            'success' => true,
            'message' => 'Password reset successfully. Default password: billing12345',
            'data' => $user
        ]);
    }
}
