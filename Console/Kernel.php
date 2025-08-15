<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('upload:image')->everyMinute();
        $schedule->command('active:provider')->everyMinute();
        $schedule->command('gif:submit')->everyMinute();
        $schedule->command('ads:remove')->everyMinute();
        $schedule->command('auto:renew')->everyMinute();
        $schedule->command('trash:mail')->everyMinute();
        $schedule->command('membership:renew')->everyMinute();
        $schedule->command('vipupgrade:provider')->everyMinute();
        $schedule->command('vipupgrade:renew')->everyMinute()->withoutOverlapping();
        
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
