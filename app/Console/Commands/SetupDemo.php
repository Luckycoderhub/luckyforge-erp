<?php

namespace App\Console\Commands;

use App\Services\DemoWorkspace;
use Illuminate\Console\Command;
use Throwable;

class SetupDemo extends Command
{
    protected $signature = 'luckyforge:demo-setup';
    protected $description = 'Prepare the isolated read-only manufacturing demo';

    public function handle(DemoWorkspace $workspace): int
    {
        try {
            $workspace->setup();
        } catch (Throwable) {
            $this->error('Demo setup refused. Check DEMO_MODE, DEMO_READ_ONLY, PDO SQLite and isolated storage permissions.');
            return self::FAILURE;
        }

        $this->info('Isolated demo verified. Login requires DEMO_LOGIN_ENABLED=true.');
        return self::SUCCESS;
    }
}
