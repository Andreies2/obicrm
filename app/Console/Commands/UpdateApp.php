<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Process\Process;
use Illuminate\Support\Facades\File;

class UpdateApp extends Command
{
    protected $signature = 'app:update';
    protected $description = 'Update the application to the latest tagged release.';

    public function handle()
    {
        try {
            $this->info('Starting application update...');

            Artisan::call('down');
            $this->info('Maintenance mode enabled.');

            $this->runProcess(['git', 'fetch', '--tags']);
            $latestTag = $this->runProcess(['git', 'describe', '--tags', '--abbrev=0']);
            $this->info("Latest tag found: {$latestTag}");

            $this->runProcess(['git', 'checkout', $latestTag]);
            $this->info("Checked out to {$latestTag}.");

            File::put(base_path('version.txt'), $latestTag);
            $this->info("Version file updated to {$latestTag}.");

            $this->runProcess(['composer', 'install', '--no-interaction', '--no-dev', '--prefer-dist']);
            $this->info('Composer dependencies updated.');

            Artisan::call('migrate', ['--force' => true]);
            $this->info('Database migrations completed.');

            Artisan::call('cache:clear');
            Artisan::call('config:clear');
            Artisan::call('route:clear');
            Artisan::call('view:clear');
            $this->info('Caches cleared.');

            Artisan::call('up');
            $this->info('Maintenance mode disabled.');

            $this->info('Application updated successfully!');

            return Command::SUCCESS;
        } catch (\Exception $e) {
            Artisan::call('up');
            $this->error('Update failed: ' . $e->getMessage());
            report($e);

            return Command::FAILURE;
        }
    }

    protected function runProcess(array $command)
    {
        $process = new Process($command);
        $process->mustRun();
        return trim($process->getOutput());
    }
}
