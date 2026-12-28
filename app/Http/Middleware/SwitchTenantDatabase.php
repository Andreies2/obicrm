<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;
use App\Models\Tenant;

class SwitchTenantDatabase
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $tenant = Tenant::where('user_id', Auth::id())->first();

            if ($tenant) {
                DB::purge('tenant');
                Config::set('database.connections.tenant.database', $tenant->database);
                DB::reconnect('tenant');
                
                // Устанавливаем соединение по умолчанию для тенанта
                Config::set('database.default', 'tenant');
            }
        }

        return $next($request);
    }
}
