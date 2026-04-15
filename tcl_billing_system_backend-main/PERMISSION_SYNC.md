# Permission Sync Service

This service automatically syncs permissions from your routes and controllers, making it easy to maintain your permission system as your codebase grows.

## Features

- **Automatic Permission Discovery**: Scans routes and controllers to find permissions
- **Smart Permission Creation**: Automatically creates permissions with proper naming and module assignment
- **No Duplicates**: Skips permissions that already exist
- **Two Sync Modes**: Sync from routes (recommended) or scan controllers directly

## Usage

### Sync from Routes (Recommended)

This is the recommended approach as it reads permissions directly from your route middleware:

```bash
php artisan permissions:sync
```

or explicitly:

```bash
php artisan permissions:sync --source=routes
```

This will:
1. Scan all routes in your application
2. Extract permissions from `permission:` middleware
3. Create any missing permissions
4. Display a summary of what was found/created

### Sync from Controllers

If you want to scan controllers and suggest permissions based on method names:

```bash
php artisan permissions:sync --source=controllers
```

You can also specify a custom path:

```bash
php artisan permissions:sync --source=controllers --path=app/Http/Controllers/Finance
```

### Verbose Output

To see existing permissions that were skipped:

```bash
php artisan permissions:sync -v
```

## How It Works

### Route-Based Sync

When syncing from routes, the service:
1. Scans all registered routes
2. Looks for `permission:` middleware (e.g., `permission:users.create`)
3. Extracts permission slugs from the middleware
4. Creates permissions with:
   - **Name**: Auto-generated from slug (e.g., `users.create` → "Create Users")
   - **Slug**: The permission identifier
   - **Module**: Extracted from route URI (e.g., `/api/v1/users` → `users`)
   - **Description**: Auto-generated based on route and HTTP method

### Controller-Based Sync

When syncing from controllers, the service:
1. Scans controller files in the specified directory
2. Finds public methods (excluding Laravel's built-in methods)
3. Generates permission slugs based on controller and method names
4. Maps common method names to actions:
   - `index`, `show` → `view`
   - `create`, `store` → `create`
   - `edit`, `update` → `update`
   - `destroy`, `delete` → `delete`

## Examples

### Example 1: Adding a New Controller

1. Create a new controller:
```php
// app/Http/Controllers/Finance/InvoiceController.php
class InvoiceController extends Controller
{
    public function index() { }
    public function create() { }
    public function store() { }
    public function show($id) { }
    public function update($id) { }
    public function destroy($id) { }
}
```

2. Add routes with permissions:
```php
// routes/api.php
Route::middleware(['permission:invoices.view'])->get('/invoices', [InvoiceController::class, 'index']);
Route::middleware(['permission:invoices.create'])->post('/invoices', [InvoiceController::class, 'store']);
Route::middleware(['permission:invoices.update'])->put('/invoices/{id}', [InvoiceController::class, 'update']);
Route::middleware(['permission:invoices.delete'])->delete('/invoices/{id}', [InvoiceController::class, 'destroy']);
```

3. Run sync:
```bash
php artisan permissions:sync
```

The service will automatically create:
- `invoices.view` - "View Invoices"
- `invoices.create` - "Create Invoices"
- `invoices.update` - "Update Invoices"
- `invoices.delete` - "Delete Invoices"

### Example 2: Output

```
Syncing permissions from routes...

+-------------------------+-------+
| Metric                  | Count |
+-------------------------+-------+
| Total Permissions Found | 15    |
| New Permissions Created | 4     |
| Existing Permissions   | 11    |
+-------------------------+-------+

New permissions created:
  • Create Invoices (invoices.create) - Module: invoices
  • View Invoices (invoices.view) - Module: invoices
  • Update Invoices (invoices.update) - Module: invoices
  • Delete Invoices (invoices.delete) - Module: invoices

✓ Permission sync completed successfully!
```

## Best Practices

1. **Use Route-Based Sync**: This is more accurate as it reads from your actual route definitions
2. **Run After Adding Routes**: Run the sync command after adding new routes with permissions
3. **Review Created Permissions**: Check the output to ensure permissions are created correctly
4. **Assign to Roles**: After syncing, assign new permissions to appropriate roles via the admin panel or API

## Integration with Admin Panel

After running the sync command, admins can:
1. View all permissions via `GET /api/v1/permissions`
2. Assign permissions to roles via `POST /api/v1/roles/{roleId}/permissions`
3. Manage permissions through the PermissionController API

## Troubleshooting

### Permissions Not Found

If permissions aren't being found:
- Ensure routes use `permission:` middleware (not `role:`)
- Check that routes are properly registered
- Use `php artisan route:list` to verify routes

### Duplicate Permissions

The service automatically prevents duplicates by checking the `slug` field. If you see duplicates, check your database for existing permissions with the same slug.

### Custom Permission Names

If you want custom permission names, you can:
1. Let the service create them automatically
2. Manually update via the API: `PUT /api/v1/permissions/{id}`
3. Or update directly in the database

## Command Options

```
Usage:
  permissions:sync [options]

Options:
  --source[=SOURCE]  Source to sync from (routes or controllers) [default: "routes"]
  --path[=PATH]       Custom path to scan controllers (only for controllers source)
  -v, --verbose       Show existing permissions that were skipped
```

## Service Class

The service is located at `app/Services/PermissionSyncService.php` and can be used directly in your code:

```php
use App\Services\PermissionSyncService;

$service = app(PermissionSyncService::class);
$result = $service->syncFromRoutes();
```

