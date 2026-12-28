<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class InstallController extends Controller
{
    public function showStep1()
    {
        $requirements = [
            'PHP Version (>= 8.2)' => version_compare(phpversion(), '8.2', '>='),
            'BCMath Extension' => extension_loaded('bcmath'),
            'Ctype Extension' => extension_loaded('ctype'),
            'Fileinfo Extension' => extension_loaded('fileinfo'),
            'JSON Extension' => extension_loaded('json'),
            'Mbstring Extension' => extension_loaded('mbstring'),
            'OpenSSL Extension' => extension_loaded('openssl'),
            'PDO Extension' => extension_loaded('pdo'),
            'Tokenizer Extension' => extension_loaded('tokenizer'),
            'XML Extension' => extension_loaded('xml'),
        ];

        $storagePermission = is_writable(storage_path());
        $bootstrapCachePermission = is_writable(base_path('bootstrap/cache'));

        return view('install.step1', compact('requirements', 'storagePermission', 'bootstrapCachePermission'));
    }

    public function showStep2(Request $request)
    {
        return view('install.step2');
    }

    public function showStep3(Request $request)
    {
        $dbCredentials = $request->only('db_host', 'db_port', 'db_database', 'db_username', 'db_password');

        config([
            'database.connections.mysql.host' => $dbCredentials['db_host'],
            'database.connections.mysql.port' => $dbCredentials['db_port'],
            'database.connections.mysql.database' => $dbCredentials['db_database'],
            'database.connections.mysql.username' => $dbCredentials['db_username'],
            'database.connections.mysql.password' => $dbCredentials['db_password'],
        ]);

        try {
            DB::connection()->getPdo();
        } catch (\Exception $e) {
            return redirect('/install/step2')->with('error', 'Could not connect to the database. Please check your credentials.');
        }

        $envFilePath = base_path('.env');
        $envFileContent = File::get($envFilePath);

        $envFileContent = preg_replace("/^DB_HOST=.*/m", "DB_HOST=" . $dbCredentials['db_host'], $envFileContent);
        $envFileContent = preg_replace("/^DB_PORT=.*/m", "DB_PORT=" . $dbCredentials['db_port'], $envFileContent);
        $envFileContent = preg_replace("/^DB_DATABASE=.*/m", "DB_DATABASE=" . $dbCredentials['db_database'], $envFileContent);
        $envFileContent = preg_replace("/^DB_USERNAME=.*/m", "DB_USERNAME=" . $dbCredentials['db_username'], $envFileContent);
        $envFileContent = preg_replace("/^DB_PASSWORD=.*/m", "DB_PASSWORD=" . $dbCredentials['db_password'], $envFileContent);

        File::put($envFilePath, $envFileContent);

        return view('install.step3');
    }

    public function finish(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        Artisan::call('migrate');

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        File::put(storage_path('installed.lock'), '');

        return redirect('/login');
    }
}
