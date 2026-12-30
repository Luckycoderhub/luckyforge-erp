<?php

namespace App\Console\Commands;

use App\Services\HrmsService;
use Illuminate\Console\Command;

class SyncUsersToEmployees extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'hrms:sync-users';

    /**
     * The console command description.
     */
    protected $description = 'Sync all existing ERP user accounts into employee master records.';

    /**
     * Execute the console command.
     */
    public function handle(HrmsService $hrmsService): int
    {
        $this->info('Synchronizing ERP users to Employee Directory...');

        $result = $hrmsService->syncAllUsersToEmployees();
        $count = $result['total_synced'];

        if ($count === 0) {
            $this->info('All ERP user accounts are already mapped to active employee records. No new sync required.');
            return self::SUCCESS;
        }

        $this->table(
            ['User ID', 'User Name', 'Employee Code', 'Department', 'Designation'],
            array_map(fn ($item) => [
                $item['user_id'],
                $item['user_name'],
                $item['employee_code'],
                $item['department'],
                $item['designation'],
            ], $result['synced'])
        );

        $this->info("Successfully synchronized {$count} ERP users into workforce employee profiles.");
        return self::SUCCESS;
    }
}
