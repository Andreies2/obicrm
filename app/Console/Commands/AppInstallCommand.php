<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Artisan;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AppInstallCommand extends Command
{
    protected $signature = 'app:install';
    protected $description = 'Install the application';

    public function handle()
    {
        $this->info('Welcome to the application installer!');

        if (File::exists(storage_path('installed.lock'))) {
            $this->error('Application is already installed.');
            return;
        }

        // 1. Database Configuration
        $this->line('\n--- Database Configuration ---');
        $db_host = $this->ask('Database Host', '127.0.0.1');
        $db_port = $this->ask('Database Port', '3306');
        $db_database = $this->ask('Database Name');
        $db_username = $this->ask('Database Username');
        $db_password = $this->secret('Database Password');

        // 2. Test Database Connection
        $this->info('Testing database connection...');
        config([
            'database.connections.mysql.host' => $db_host,
            'database.connections.mysql.port' => $db_port,
            'database.connections.mysql.database' => $db_database,
            'database.connections.mysql.username' => $db_username,
            'database.connections.mysql.password' => $db_password,
        ]);

        try {
            DB::connection()->getPdo();
            $this->info('Database connection successful!');
        } catch (\Exception $e) {
            $this->error('Database connection failed: ' . $e->getMessage());
            return;
        }

        // 3. Update .env file
        $this->updateEnvFile($db_host, $db_port, $db_database, $db_username, $db_password);

        // 4. Run Migrations
        $this->info('Running database migrations...');
        Artisan::call('migrate');
        $this->info(Artisan::output());

        // 5. Create Admin User
        $this->line('\n--- Administrator Account ---');
        $name = $this->ask('Admin Name');
        $email = $this->ask('Admin Email');
        $password = $this->secret('Admin Password');
        $password_confirmation = $this->secret('Confirm Admin Password');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password_confirmation
        ], [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            $this->error('Admin user creation failed:');
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return;
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
        ]);

        $this->info('Admin user created successfully!');

        // 6. Create lock file
        File::put(storage_path('installed.lock'), '');

        $this->info('\nApplication installed successfully!');
    }

    private function updateEnvFile($db_host, $db_port, $db_database, $db_username, $db_password)
    {
        $envFilePath = base_path('.env');
        $envFileContent = File::get($envFilePath);

        $envFileContent = preg_replace("/^DB_HOST=.*/m", "DB_HOST=" . $db_host, $envFileContent);
        $envFileContent = preg_replace("/^DB_PORT=.*/m", "DB_PORT=" . $db_port, $envFileContent);
        $envFileContent = preg_replace("/^DB_DATABASE=.*/m", "DB_DATABASE=" . $db_database, $envFileContent);
        $envFileContent = preg_replace("/^DB_USERNAME=.*/m", "DB_USERNAME=" . $db_username, $envFileContent);
        $envFileContent = preg_replace("/^DB_PASSWORD=.*/m", "DB_PASSWORD=" . $db_password, $envFileContent);

        File::put($envFilePath, $envFileContent);

        // Clear config cache
        Artisan::call('config:clear');
    }
}
