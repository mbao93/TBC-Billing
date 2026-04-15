<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;

class CheckPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$permissions
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        try {
            // Get the authenticated user from JWT token
            $user = JWTAuth::parseToken()->authenticate();

            if (!$user) {
                return response()->json([
                    'error' => 'Unauthorized',
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Load user roles with permissions
            $user->load('roles.permissions');

            // Check if user has any of the required permissions
            $hasPermission = false;
            foreach ($permissions as $permission) {
                // Handle comma-separated permissions (e.g., "users.create,users.update")
                $permissionList = array_map('trim', explode(',', $permission));
                foreach ($permissionList as $requiredPermission) {
                    if ($user->hasPermission($requiredPermission)) {
                        $hasPermission = true;
                        break 2; // Break out of both loops
                    }
                }
            }

            if (!$hasPermission) {
                return response()->json([
                    'error' => 'Forbidden',
                    'message' => 'You do not have permission to access this resource. Required permission(s): ' . implode(', ', $permissions)
                ], 403);
            }

            return $next($request);
        } catch (JWTException $e) {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => 'Token is invalid or expired'
            ], 401);
        }
    }
}
