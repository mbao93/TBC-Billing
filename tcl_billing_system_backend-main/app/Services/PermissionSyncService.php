<?php

namespace App\Services;

use App\Models\Auth\Permission;
use App\Models\Auth\Role;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionMethod;

class PermissionSyncService
{
    /**
     * Sync permissions from routes
     * Scans all routes and extracts permissions from middleware
     */
    public function syncFromRoutes(): array
    {
        $permissions = [];
        $created = 0;
        $existing = 0;

        // Get all routes
        $routes = Route::getRoutes();

        foreach ($routes as $route) {
            // Get middleware for this route
            $middleware = $route->middleware();

            foreach ($middleware as $middlewareItem) {
                // Check if it's a permission middleware
                if (Str::startsWith($middlewareItem, 'permission:')) {
                    // Extract permission slugs
                    $permissionString = Str::after($middlewareItem, 'permission:');

                    // Handle multiple permissions (comma-separated)
                    $permissionSlugs = array_map('trim', explode(',', $permissionString));

                    foreach ($permissionSlugs as $slug) {
                        if (!empty($slug) && !isset($permissions[$slug])) {
                            $permissions[$slug] = $this->generatePermissionData($slug, $route);
                        }
                    }
                }
            }
        }

        // Create or update permissions
        $createdPermissions = [];
        $existingPermissions = [];

        foreach ($permissions as $slug => $data) {
            $permission = Permission::updateOrCreate(
                ['slug' => $slug],
                $data
            );

            if ($permission->wasRecentlyCreated) {
                $created++;
                $createdPermissions[$slug] = $data;
            } else {
                $existing++;
                $existingPermissions[$slug] = $data;
            }
        }

        // Ensure Admin role has all permissions (including newly created ones)
        $this->ensureAdminHasAllPermissions();

        return [
            'total' => count($permissions),
            'created' => $created,
            'existing' => $existing,
            'permissions' => $permissions,
            'created_list' => $createdPermissions,
            'existing_list' => $existingPermissions,
        ];
    }

    /**
     * Sync permissions from controllers
     * Scans controller methods and suggests permissions
     */
    public function syncFromControllers(array $controllerPaths = null): array
    {
        if ($controllerPaths === null) {
            $controllerPaths = [app_path('Http/Controllers')];
        }

        $permissions = [];
        $created = 0;
        $existing = 0;

        foreach ($controllerPaths as $path) {
            $controllers = $this->scanControllers($path);

            foreach ($controllers as $controller => $methods) {
                foreach ($methods as $method) {
                    $slug = $this->generatePermissionSlug($controller, $method);

                    if (!isset($permissions[$slug])) {
                        $permissions[$slug] = [
                            'name' => $this->generatePermissionName($controller, $method),
                            'slug' => $slug,
                            'module' => $this->extractModule($controller),
                            'description' => $this->generateDescription($controller, $method),
                        ];
                    }
                }
            }
        }

        // Create or update permissions
        $createdPermissions = [];
        $existingPermissions = [];

        foreach ($permissions as $slug => $data) {
            $permission = Permission::firstOrCreate(
                ['slug' => $slug],
                $data
            );

            if ($permission->wasRecentlyCreated) {
                $created++;
                $createdPermissions[$slug] = $data;
            } else {
                $existing++;
                $existingPermissions[$slug] = $data;
            }
        }

        // Ensure Admin role has all permissions (including newly created ones)
        $this->ensureAdminHasAllPermissions();

        return [
            'total' => count($permissions),
            'created' => $created,
            'existing' => $existing,
            'permissions' => $permissions,
            'created_list' => $createdPermissions,
            'existing_list' => $existingPermissions,
        ];
    }

    /**
     * Ensure Admin role has all permissions
     * This method is called after syncing to ensure admin always has access to everything
     */
    protected function ensureAdminHasAllPermissions(): void
    {
        $adminRole = Role::where('name', 'Admin')->first();

        if ($adminRole) {
            $allPermissions = Permission::all()->pluck('id');
            $adminRole->permissions()->sync($allPermissions);
        }
    }

    /**
     * Generate permission data from route
     */
    protected function generatePermissionData(string $slug, $route): array
    {
        $uri = $route->uri();
        $methods = $route->methods();
        $action = $route->getAction();

        $module = $this->extractModuleFromRouteAction($action);
        if (!$module) {
            $module = $this->extractModuleFromUri($uri);
        }

        // Determine action type from HTTP method
        $actionType = $this->getActionTypeFromMethod($methods[0] ?? 'GET');

        return [
            'name' => $this->slugToName($slug),
            'slug' => $slug,
            'module' => $module,
            'description' => "Permission for {$actionType} on {$uri}",
        ];
    }
    protected function extractModuleFromRouteAction(array $action): ?string
    {
        $controller = $action['controller'] ?? null;
        if (!$controller || !str_contains($controller, '@')) {
            return null;
        }

        [$class] = explode('@', $controller);
        if (!class_exists($class)) {
            return null;
        }

        return $this->extractModule($class);
    }

    protected function extractModuleFromUri(string $uri): string
    {
        $segments = array_values(array_filter(explode('/', $uri)));
        $segments = array_values(array_filter($segments, function ($segment) {
            return !in_array($segment, ['api', 'v1'], true);
        }));

        return $segments[0] ?? 'general';
    }


    /**
     * Scan controllers in a directory
     */
    protected function scanControllers(string $path): array
    {
        $controllers = [];

        if (!is_dir($path)) {
            return $controllers;
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path)
        );

        foreach ($files as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $filePath = $file->getRealPath();
                $className = $this->getClassNameFromFile($filePath);

                if ($className && class_exists($className)) {
                    $reflection = new ReflectionClass($className);

                    // Only process controllers that extend Controller
                    if ($reflection->isSubclassOf(\App\Http\Controllers\Controller::class)) {
                        $methods = $this->getPublicMethods($reflection);
                        if (!empty($methods)) {
                            $controllers[$className] = $methods;
                        }
                    }
                }
            }
        }

        return $controllers;
    }

    /**
     * Get public methods from a controller
     */
    protected function getPublicMethods(ReflectionClass $reflection): array
    {
        $methods = [];
        $excludedMethods = [
            '__construct',
            '__destruct',
            '__call',
            '__callStatic',
            '__get',
            '__set',
            '__isset',
            '__unset',
            '__sleep',
            '__wakeup',
            '__toString',
            '__invoke',
            '__set_state',
            '__clone',
            '__debugInfo',
            'middleware',
        ];

        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $methodName = $method->getName();

            // Skip excluded methods and inherited methods
            if (!in_array($methodName, $excludedMethods) &&
                $method->getDeclaringClass()->getName() === $reflection->getName()) {
                $methods[] = $methodName;
            }
        }

        return $methods;
    }

    /**
     * Generate permission slug from controller and method
     */
    protected function generatePermissionSlug(string $controller, string $method): string
    {
        // Extract controller name (e.g., App\Http\Controllers\Auth\AuthController -> auth)
        $controllerName = class_basename($controller);
        $controllerName = Str::replaceLast('Controller', '', $controllerName);
        $controllerName = Str::snake($controllerName);

        // Map method names to actions
        $actionMap = [
            'index' => 'view',
            'show' => 'view',
            'create' => 'create',
            'store' => 'create',
            'edit' => 'update',
            'update' => 'update',
            'destroy' => 'delete',
            'delete' => 'delete',
        ];

        $action = $actionMap[strtolower($method)] ?? Str::snake($method);

        return "{$controllerName}.{$action}";
    }

    /**
     * Generate permission name from controller and method
     */
    protected function generatePermissionName(string $controller, string $method): string
    {
        $controllerName = class_basename($controller);
        $controllerName = Str::replaceLast('Controller', '', $controllerName);
        $controllerName = Str::title(Str::replace('_', ' ', Str::snake($controllerName)));

        $actionMap = [
            'index' => 'View',
            'show' => 'View',
            'create' => 'Create',
            'store' => 'Create',
            'edit' => 'Update',
            'update' => 'Update',
            'destroy' => 'Delete',
            'delete' => 'Delete',
        ];

        $action = $actionMap[strtolower($method)] ?? Str::title(Str::replace('_', ' ', Str::snake($method)));

        return "{$action} {$controllerName}";
    }

    /**
     * Extract module from controller namespace
     */
    protected function extractModule(string $controller): string
    {
        $controllerName = class_basename($controller);
        $controllerName = Str::replaceLast('Controller', '', $controllerName);

        return Str::title(Str::replace('_', ' ', Str::snake($controllerName)));
    }

    /**
     * Generate description for permission
     */
    protected function generateDescription(string $controller, string $method): string
    {
        $controllerName = class_basename($controller);
        $controllerName = Str::replaceLast('Controller', '', $controllerName);
        $controllerName = Str::title(Str::replace('_', ' ', Str::snake($controllerName)));

        $actionMap = [
            'index' => 'view list of',
            'show' => 'view details of',
            'create' => 'show form to create',
            'store' => 'create new',
            'edit' => 'show form to edit',
            'update' => 'update',
            'destroy' => 'delete',
            'delete' => 'delete',
        ];

        $action = $actionMap[strtolower($method)] ?? Str::lower(Str::snake($method));

        return "Permission to {$action} {$controllerName}";
    }

    /**
     * Get action type from HTTP method
     */
    protected function getActionTypeFromMethod(string $method): string
    {
        $map = [
            'GET' => 'view',
            'POST' => 'create',
            'PUT' => 'update',
            'PATCH' => 'update',
            'DELETE' => 'delete',
        ];

        return $map[$method] ?? 'access';
    }

    /**
     * Convert slug to readable name
     */
    protected function slugToName(string $slug): string
    {
        $parts = explode('.', $slug);
        $module = Str::title(str_replace('_', ' ', $parts[0] ?? ''));
        $action = Str::title($parts[1] ?? 'access');

        return "{$action} {$module}";
    }

    /**
     * Get class name from file
     */
    protected function getClassNameFromFile(string $filePath): ?string
    {
        $content = file_get_contents($filePath);

        // Extract namespace
        if (preg_match('/namespace\s+([^;]+);/', $content, $namespaceMatch)) {
            $namespace = $namespaceMatch[1];

            // Extract class name
            if (preg_match('/class\s+(\w+)/', $content, $classMatch)) {
                return $namespace . '\\' . $classMatch[1];
            }
        }

        return null;
    }
}
