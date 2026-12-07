<?php

namespace App\Console\Commands;

use App\Services\LifecycleService;
use Illuminate\Console\Command;

class RunMutaraBookItLifecycle extends Command
{
    protected $signature = 'mutarobookit:lifecycle';

    protected $description = 'Expire pending requests and no-shows, complete finished bookings, send reminders and sync room statuses.';

    public function handle(LifecycleService $lifecycle): int
    {
        $result = $lifecycle->run();

        $this->info('MutaraBookIt! lifecycle completed.');
        $this->table(['Metric', 'Count'], [
            ['Expired student requests', $result['expired_requests']],
            ['Expired bookings (no-show)', $result['expired_bookings']],
            ['Completed bookings', $result['completed_bookings']],
            ['Reminders sent', $result['reminders']],
        ]);

        return self::SUCCESS;
    }
}
