<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Process\Process;

class UpdateApp extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:update';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update the application from the git repository.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        try {
            $this->info('Starting application update...');

            // 1. Enable maintenance mode
            Artisan::call('down');
            $this->info('Maintenance mode enabled.');

            // 2. Pull the latest changes from the git repository
            $this->runProcess(['git', 'pull', 'origin', 'main']);
            $this->info('Code updated from repository.');

            // 3. Install/update composer dependencies
            $this->runProcess(['composer', 'install', '--no-interaction', '--no-dev', '--prefer-dist']);
            $this->info('Composer dependencies updated.');

            // 4. Run database migrations
            Artisan::call('migrate', ['--force' => true]);
            $this->info('Database migrations completed.');

            // 5. Clear caches
            Artisan::call('cache:clear');
            Artisan::call('config:clear');
            Artisan::call('route:clear');
            Artisan::call('view:clear');
            $this->info('Caches cleared.');

            // 6. Disable maintenance mode
            Artisan::call('up');
            $this->info('Maintenance mode disabled.');

            $this->info('Application updated successfully!');

            return Command::SUCCESS;
        } catch (\Exception $e) {
            // If anything goes wrong, try to bring the app back up
            Artisan::call('up');
            $this->error('Update failed: ' . $e->getMessage());
            report($e);

            return Command::FAILURE;
        }
    }

    /**
     * Helper to run a shell command and check for errors.
     */
    protected function runProcess(array $command)
    {
        $process = new Process($command);
        $process->mustRun(); // This will throw an exception on a non-zero exit code
    }
}
