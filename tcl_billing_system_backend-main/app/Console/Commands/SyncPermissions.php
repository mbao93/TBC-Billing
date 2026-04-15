<?php

namespace App\Console\Commands;

use App\Services\PermissionSyncService;
use Illuminate\Console\Command;

class SyncPermissions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'permissions:sync
                            {--source=routes : Source to sync from (routes or controllers)}
                            {--path= : Custom path to scan controllers (only for controllers source)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync permissions from routes or controllers. Automatically creates permissions for new endpoints.';

    /**
     * Execute the console command.
     */
    public function handle(PermissionSyncService $service)
    {
        $source = $this->option('source');

        $this->info("Syncing permissions from {$source}...");
        $this->newLine();

        try {
            if ($source === 'controllers') {
                $path = $this->option('path') ?: app_path('Http/Controllers');
                $result = $service->syncFromControllers([$path]);
            } else {
                $result = $service->syncFromRoutes();
            }

            $this->displayResults($result);

            $this->newLine();
            $this->info('✓ Permission sync completed successfully!');

            // Verify Admin has all permissions
            $adminRole = \App\Models\Auth\Role::where('name', 'Admin')->first();
            if ($adminRole) {
                $adminPermissionCount = $adminRole->permissions()->count();
                $totalPermissionCount = \App\Models\Auth\Permission::count();
                $this->info("✓ Admin role has been updated with all permissions ({$adminPermissionCount}/{$totalPermissionCount})");
            }

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error('✗ Error syncing permissions: ' . $e->getMessage());
            $this->error($e->getTraceAsString());
            return Command::FAILURE;
        }
    }

    /**
     * Display sync results
     */
    protected function displayResults(array $result): void
    {
        $this->table(
            ['Metric', 'Count'],
            [
                ['Total Permissions Found', $result['total']],
                ['New Permissions Created', $result['created']],
                ['Existing Permissions', $result['existing']],
            ]
        );

        if ($result['created'] > 0 && isset($result['created_list'])) {
            $this->newLine();
            $this->info('New permissions created:');
            foreach ($result['created_list'] as $slug => $data) {
                $module = $data['module'] ?? 'general';
                $this->line("  • {$data['name']} ({$slug}) - Module: {$module}");
            }
        }

        if ($result['existing'] > 0 && $this->option('verbose') && isset($result['existing_list'])) {
            $this->newLine();
            $this->comment('Existing permissions (skipped):');
            foreach ($result['existing_list'] as $slug => $data) {
                $this->line("  • {$data['name']} ({$slug})");
            }
        }
    }
}
