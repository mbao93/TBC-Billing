<?php

namespace App\Http\Controllers\Auth;

use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Auth\Role;
use App\Models\BillingProfile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Mail\WelcomeUserMail;
use App\Http\Controllers\Controller;
use OpenApi\Attributes as OA;

class AuthController extends Controller
{
    /**
     * Register a new user
     */
    #[OA\Post(
        path: "/register",
        summary: "Register a new user",
        description: "Register a new user with role assignment based on position. Default password 'billing12345' will be set if password is not provided. Requires users.create permission.",
        tags: ["Authentication"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["full_name", "email", "staff_id", "position"],
                properties: [
                    new OA\Property(property: "full_name", type: "string", example: "John Doe"),
                    new OA\Property(property: "email", type: "string", format: "email", example: "john.doe@example.com"),
                    new OA\Property(property: "password", type: "string", format: "password", nullable: true, description: "Optional. If not provided, default password 'billing12345' will be set"),
                    new OA\Property(property: "staff_id", type: "string", example: "STAFF001"),
                    new OA\Property(property: "position", type: "string", example: "Finance Officer", enum: ["Admin", "Finance Officer", "Customer Support", "Auditor"]),
                    new OA\Property(property: "department", type: "string", nullable: true, example: "Finance"),
                    new OA\Property(property: "government_agency", type: "string", nullable: true, example: "Ministry of Finance"),
                    new OA\Property(property: "national_id", type: "string", nullable: true, example: "1234567890123456"),
                    new OA\Property(property: "office_location", type: "string", nullable: true, example: "Dar es Salaam"),
                    new OA\Property(property: "phone_number", type: "string", nullable: true, example: "+255712345678"),
                    new OA\Property(property: "emergency_contact", type: "string", nullable: true, example: "+255712345679"),
                    new OA\Property(property: "hire_date", type: "string", format: "date", nullable: true, example: "2024-01-15"),
                    new OA\Property(property: "employment_status", type: "string", nullable: true, enum: ["active", "inactive", "suspended"], example: "active"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "User registered successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "user", type: "object"),
                        new OA\Property(property: "token", type: "string", example: "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."),
                        new OA\Property(property: "message", type: "string", example: "User registered successfully"),
                    ]
                )
            ),
            new OA\Response(response: 400, description: "Bad Request"),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 403, description: "Forbidden - Missing permission"),
            new OA\Response(response: 422, description: "Validation Error"),
        ]
    )]
    public function register(Request $request)
    {
        // Validate the input data
        $validated = $request->validate([
            'full_name' => 'required|string',
            'email' => 'required|email|unique:users,email',
            'password' => 'nullable|min:6', // Optional, will use default if not provided
            'staff_id' => 'required|string|unique:users,staff_id', // Unique staff ID for government employees
            'position' => 'required|string', // Position is required to assign role
            'department' => 'nullable|string', // Department where the user works
            'government_agency' => 'nullable|string', // Government agency
            'national_id' => 'nullable|string|unique:users,national_id', // National ID for Tanzanian citizens
            'office_location' => 'nullable|string', // Office location
            'phone_number' => 'nullable|string', // Staff phone number
            'emergency_contact' => 'nullable|string', // Emergency contact number
            'hire_date' => 'nullable|date', // Date when the staff was hired
            'employment_status' => 'nullable|in:active,inactive,suspended', // Employment status
        ]);

        // Set default password if not provided
        $defaultPassword = 'billing12345';
        $isDefaultPassword = !isset($validated['password']) || empty($validated['password']);
        $plainPassword = $isDefaultPassword ? $defaultPassword : $validated['password'];
        $password = Hash::make($plainPassword);

        // Create the user with the validated data
        $user = User::create([
            'full_name' => $validated['full_name'],
            'email' => $validated['email'],
            'password' => $password,
            'staff_id' => $validated['staff_id'],
            'position' => $validated['position'],
            'department' => $validated['department'],
            'government_agency' => $validated['government_agency'],
            'national_id' => $validated['national_id'],
            'office_location' => $validated['office_location'],
            'phone_number' => $validated['phone_number'],
            'emergency_contact' => $validated['emergency_contact'],
            'hire_date' => $validated['hire_date'],
            'employment_status' => $validated['employment_status'] ?? 'active', // Default to 'active' if not provided
        ]);

        // Dynamically assign a role based on position
        $roleName = $this->assignRoleByPosition($validated['position']);

        // Find the role from the database
        $role = Role::where('name', $roleName)->first();

        // If role exists, attach it to the user
        if ($role) {
            $user->roles()->attach($role);
        } else {
            return response()->json(['error' => 'Role not found'], 400);
        }

        // Create billing profile for user (BRD: one profile per user, user_id, phone, email, status)
        BillingProfile::firstOrCreate(
            ['user_id' => $user->id],
            [
                'email' => $user->email,
                'phone_number' => $user->phone_number ?? null,
                'status' => 'active',
            ]
        );

        // Send welcome email with default password if default password was used
        if ($isDefaultPassword) {
            try {
                Mail::to($user->email)->send(new WelcomeUserMail($user, $defaultPassword));
            } catch (\Exception $e) {
                // Log error but don't fail registration
                Log::error('Failed to send welcome email: ' . $e->getMessage());
            }
        }

        // Generate JWT token for the user
        $token = JWTAuth::fromUser($user);

        // Return user data and token
        return response()->json([
            'user' => $user,
            'token' => $token,
            'message' => 'User registered successfully' . ($isDefaultPassword ? '. Welcome email with default password has been sent.' : '')
        ]);
    }

    /**
     * Register a new customer (public).
     */
    #[OA\Post(
        path: "/customers/register",
        summary: "Register a customer",
        description: "Register a new customer with full name, email, phone number, and password.",
        tags: ["Customers"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["full_name", "email", "phone_number", "password"],
                properties: [
                    new OA\Property(property: "full_name", type: "string", example: "Jane Doe"),
                    new OA\Property(property: "email", type: "string", format: "email", example: "jane@example.com"),
                    new OA\Property(property: "phone_number", type: "string", example: "+255712345678"),
                    new OA\Property(property: "password", type: "string", format: "password", minLength: 6, example: "Secret123"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Customer registered successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "user", type: "object"),
                        new OA\Property(property: "token", type: "string", example: "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."),
                        new OA\Property(property: "message", type: "string", example: "Customer registered successfully"),
                    ]
                )
            ),
            new OA\Response(response: 422, description: "Validation Error"),
        ]
    )]
    public function registerCustomer(Request $request)
    {
        $validated = $request->validate([
            'full_name' => 'required|string',
            'email' => 'required|email|unique:users,email',
            'phone_number' => 'required|string',
            'password' => 'required|string|min:6',
        ]);

        $user = User::create([
            'full_name' => $validated['full_name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'staff_id' => $this->generateCustomerStaffId(),
            'position' => 'Customer',
            'department' => null,
            'government_agency' => null,
            'national_id' => null,
            'office_location' => null,
            'phone_number' => $validated['phone_number'],
            'emergency_contact' => null,
            'hire_date' => null,
            'employment_status' => 'active',
        ]);

        $role = Role::firstOrCreate(
            ['name' => 'Customer'],
            ['description' => 'Customer role with access to the Customer module']
        );
        $user->roles()->syncWithoutDetaching([$role->id]);

        BillingProfile::firstOrCreate(
            ['user_id' => $user->id],
            [
                'email' => $user->email,
                'phone_number' => $user->phone_number ?? null,
                'status' => 'active',
            ]
        );

        $token = JWTAuth::fromUser($user);

        return response()->json([
            'user' => $user,
            'token' => $token,
            'message' => 'Customer registered successfully',
        ], 201);
    }

    /**
     * Customer login (public).
     */
    #[OA\Post(
        path: "/customers/login",
        summary: "Customer login",
        description: "Authenticate a customer and return JWT token.",
        tags: ["Customers"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["email", "password"],
                properties: [
                    new OA\Property(property: "email", type: "string", format: "email", example: "jane@example.com"),
                    new OA\Property(property: "password", type: "string", format: "password", example: "Secret123"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Login successful",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "user", type: "object"),
                        new OA\Property(property: "token", type: "string", example: "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."),
                        new OA\Property(property: "message", type: "string", example: "Customer logged in successfully"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthorized - Invalid credentials"),
            new OA\Response(response: 403, description: "Forbidden - Not a customer or inactive"),
        ]
    )]
    public function loginCustomer(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $validated['email'])->first();
        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => 'Invalid credentials',
            ], 401);
        }

        if ($user->employment_status !== 'active') {
            return response()->json([
                'error' => 'Forbidden',
                'message' => 'Your account is not active.',
            ], 403);
        }

        if ($user->position !== 'Customer' && !$user->hasRole('Customer')) {
            return response()->json([
                'error' => 'Forbidden',
                'message' => 'Not a customer account.',
            ], 403);
        }

        BillingProfile::firstOrCreate(
            ['user_id' => $user->id],
            [
                'email' => $user->email,
                'phone_number' => $user->phone_number ?? null,
                'status' => 'active',
            ]
        );

        $token = JWTAuth::fromUser($user);
        $access = $this->buildCustomerAccessSummary($user);
        $billingProfile = $user->billingProfile()->first();

        return response()->json([
            'user' => $user,
            'token' => $token,
            'billing_profile' => $billingProfile,
            'access' => $access,
            'message' => 'Customer logged in successfully',
        ]);
    }

    // Assign role based on position
    private function assignRoleByPosition($position)
    {
        // Define roles based on position
        switch ($position) {
            case 'Admin':
                return 'Admin';
            case 'Finance Officer':
                return 'Finance Officer';
            case 'Customer Support':
                return 'Customer Support';
            case 'Auditor':
                return 'Auditor';
            default:
                return 'Admin'; // Default role if position doesn't match any predefined ones
        }
    }

    private function generateCustomerStaffId(): string
    {
        do {
            $staffId = 'CUST-' . Str::upper(Str::random(8));
        } while (User::where('staff_id', $staffId)->exists());

        return $staffId;
    }

    private function buildCustomerAccessSummary(User $user): array
    {
        $subscriptions = $user->subscriptions()
            ->with('subscriptionType')
            ->latest('end_date')
            ->get()
            ->map(function ($subscription) {
                return [
                    'id' => $subscription->id,
                    'type' => $subscription->subscriptionType?->name,
                    'status' => $subscription->status,
                    'start_date' => $subscription->start_date,
                    'end_date' => $subscription->end_date,
                    'is_active' => $subscription->isActive(),
                    'is_expired' => $subscription->isExpired(),
                ];
            });

        $ppvPurchases = $user->ppvPurchases()
            ->with('contentCategory')
            ->latest('access_expires_at')
            ->get()
            ->map(function ($ppv) {
                return [
                    'id' => $ppv->id,
                    'content_category' => $ppv->contentCategory?->name,
                    'content_id' => $ppv->content_id,
                    'status' => $ppv->status,
                    'access_starts_at' => $ppv->access_starts_at,
                    'access_expires_at' => $ppv->access_expires_at,
                    'is_active' => $ppv->isAccessActive(),
                ];
            });

        $adverts = $user->adverts()
            ->with('pricingRule')
            ->latest('expires_at')
            ->get()
            ->map(function ($advert) {
                return [
                    'id' => $advert->id,
                    'type' => $advert->type,
                    'format' => $advert->format,
                    'status' => $advert->status,
                    'published_at' => $advert->published_at,
                    'expires_at' => $advert->expires_at,
                    'is_active' => $advert->isActive(),
                ];
            });

        return [
            'subscriptions' => [
                'has_any' => $subscriptions->isNotEmpty(),
                'has_active' => $subscriptions->contains('is_active', true),
                'items' => $subscriptions,
            ],
            'ppv' => [
                'has_any' => $ppvPurchases->isNotEmpty(),
                'has_active' => $ppvPurchases->contains('is_active', true),
                'items' => $ppvPurchases,
            ],
            'adverts' => [
                'has_any' => $adverts->isNotEmpty(),
                'has_active' => $adverts->contains('is_active', true),
                'items' => $adverts,
            ],
        ];
    }

    /**
     * Login user
     */
    #[OA\Post(
        path: "/login",
        summary: "User login",
        description: "Authenticate user and return JWT token with user roles and permissions",
        tags: ["Authentication"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["email", "password"],
                properties: [
                    new OA\Property(property: "email", type: "string", format: "email", example: "admin@billing.co.tz"),
                    new OA\Property(property: "password", type: "string", format: "password", example: "adminbilling123"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Login successful",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "user", type: "object"),
                        new OA\Property(property: "roles", type: "array", items: new OA\Items(type: "object")),
                        new OA\Property(property: "permissions", type: "array", items: new OA\Items(type: "object")),
                        new OA\Property(property: "token", type: "string", example: "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."),
                        new OA\Property(property: "message", type: "string", example: "User logged in successfully"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthorized - Invalid credentials"),
        ]
    )]
    public function login(Request $request)
    {
        // Validate email and password input
        $credentials = $request->only('email', 'password');

        // Check if user exists
        $user = User::where('email', $credentials['email'])->first();

        if (!$user) {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => 'Invalid credentials'
            ], 401);
        }

        // Check if user is active
        if ($user->employment_status !== 'active') {
            return response()->json([
                'error' => 'Forbidden',
                'message' => 'Your account is not active. Please contact administrator.'
            ], 403);
        }

        // Check if password matches
        if (!Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => 'Invalid credentials'
            ], 401);
        }

        // Check if user is using default password
        $defaultPassword = 'billing12345';
        if (Hash::check($defaultPassword, $user->password)) {
            return response()->json([
                'error' => 'Password Change Required',
                'message' => 'You are using the default password. Please change your password before logging in.',
                'requires_password_change' => true,
                'user_id' => $user->id
            ], 403);
        }

        // Generate JWT token
        $token = JWTAuth::fromUser($user);
        $user->load('roles.permissions');

        // Get all user permissions
        $permissions = $user->permissions();

        // Return user, roles, permissions, and token
            return response()->json([
                'user' => $user,
                'roles' => $user->roles,
            'permissions' => $permissions,
                'token' => $token,
                'message' => 'User logged in successfully'
            ]);
        }

    /**
     * Change user password
     */
    #[OA\Post(
        path: "/change-password",
        summary: "Change user password",
        description: "Change the password for a user. Can be used to change from default password. Requires either JWT token (for authenticated users) or email + current_password (for users changing default password).",
        tags: ["Authentication"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["new_password", "new_password_confirmation"],
                properties: [
                    new OA\Property(property: "email", type: "string", format: "email", nullable: true, example: "user@example.com", description: "Email (required if not authenticated via token)"),
                    new OA\Property(property: "current_password", type: "string", format: "password", nullable: true, example: "billing12345", description: "Current password (required if not authenticated via token)"),
                    new OA\Property(property: "new_password", type: "string", format: "password", example: "newSecurePassword123", minLength: 6, description: "New password (minimum 6 characters)"),
                    new OA\Property(property: "new_password_confirmation", type: "string", format: "password", example: "newSecurePassword123", description: "Confirm new password"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Password changed successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Password changed successfully"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthorized"),
            new OA\Response(response: 422, description: "Validation Error"),
        ]
    )]
    public function changePassword(Request $request)
    {
        // Try to get user from JWT token first
        try {
            $user = JWTAuth::parseToken()->authenticate();
        } catch (\Exception $e) {
            $user = null;
        }

        // If not authenticated via token, require email and current_password
        if (!$user) {
            $validated = $request->validate([
                'email' => 'required|email|exists:users,email',
                'current_password' => 'required|string',
                'new_password' => 'required|string|min:6|confirmed',
            ]);

            $user = User::where('email', $validated['email'])->first();

            if (!$user) {
                return response()->json([
                    'error' => 'Unauthorized',
                    'message' => 'User not found'
                ], 401);
            }

            // Verify current password
            if (!Hash::check($validated['current_password'], $user->password)) {
                return response()->json([
                    'error' => 'Invalid Password',
                    'message' => 'Current password is incorrect'
                ], 422);
            }

            $newPassword = $validated['new_password'];
        } else {
            // Authenticated user - validate request
            $validated = $request->validate([
                'current_password' => 'required|string',
                'new_password' => 'required|string|min:6|confirmed',
            ]);

            // Verify current password
            if (!Hash::check($validated['current_password'], $user->password)) {
                return response()->json([
                    'error' => 'Invalid Password',
                    'message' => 'Current password is incorrect'
                ], 422);
            }

            $newPassword = $validated['new_password'];
        }

        $validated = $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        // Check if new password is same as current
        if (Hash::check($newPassword, $user->password)) {
            return response()->json([
                'error' => 'Invalid Password',
                'message' => 'New password must be different from current password'
            ], 422);
        }

        // Update password
        $user->update([
            'password' => Hash::make($newPassword)
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Password changed successfully'
        ]);
    }
}
