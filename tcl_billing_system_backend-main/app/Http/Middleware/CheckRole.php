<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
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

            // Load user roles
            $user->load('roles');

            // Get user's role names
            $userRoles = $user->roles->pluck('name')->toArray();
            
            // Check if user has any of the required roles
            $hasRole = false;
            foreach ($roles as $role) {
                // Handle comma-separated roles (e.g., "Admin,Finance Officer")
                $roleList = array_map('trim', explode(',', $role));
                foreach ($roleList as $requiredRole) {
                    if (in_array($requiredRole, $userRoles)) {
                        $hasRole = true;
                        break 2; // Break out of both loops
                    }
                }
            }

            if (!$hasRole) {
                return response()->json([
                    'error' => 'Forbidden',
                    'message' => 'You do not have permission to access this resource. Required role(s): ' . implode(', ', $roles)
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

