<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Models\User;
use App\Models\Tenant;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;

class AuthController extends Controller
{
    /**
     * РџРѕРєР°Р·Р°С‚СЊ С„РѕСЂРјСѓ СЂРµРіРёСЃС‚СЂР°С†РёРё.
     */
    public function showRegistrationForm()
    {
        return view('auth.register');
    }

    /**
     * РћР±СЂР°Р±РѕС‚Р°С‚СЊ Р·Р°РїСЂРѕСЃ РЅР° СЂРµРіРёСЃС‚СЂР°С†РёСЋ.
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($validator->fails()) {
            return redirect('register')
                        ->withErrors($validator)
                        ->withInput();
        }

        // РЎРѕР·РґР°РµРј РїРѕР»СЊР·РѕРІР°С‚РµР»СЏ РІ РѕСЃРЅРѕРІРЅРѕР№ Р±Р°Р·Рµ РґР°РЅРЅС‹С…
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // РЎРѕР·РґР°РµРј Р·Р°РїРёСЃСЊ Рѕ С‚РµРЅР°РЅС‚Рµ
        $tenant_db_name = 'tenant_' . $user->id;
        $tenant = Tenant::create([
            'user_id' => $user->id,
            'name' => $request->name . ' Team',
            'database' => $tenant_db_name,
        ]);

        // РЎРѕР·РґР°РµРј РЅРѕРІСѓСЋ Р±Р°Р·Сѓ РґР°РЅРЅС‹С… РґР»СЏ С‚РµРЅР°РЅС‚Р°
        DB::statement("CREATE DATABASE {$tenant_db_name}");

        // РќР°СЃС‚СЂР°РёРІР°РµРј Рё РїРµСЂРµРєР»СЋС‡Р°РµРјСЃСЏ РЅР° СЃРѕРµРґРёРЅРµРЅРёРµ СЃ Р±Р°Р·РѕР№ РґР°РЅРЅС‹С… С‚РµРЅР°РЅС‚Р°
        $this->switchToTenantDatabase($tenant_db_name);

        // Р’С‹РїРѕР»РЅСЏРµРј РјРёРіСЂР°С†РёРё РґР»СЏ С‚РµРЅР°РЅС‚Р°
        Artisan::call('migrate', [
            '--database' => 'tenant',
            '--path' => 'database/migrations/tenant',
        ]);

        // Р’РѕР·РІСЂР°С‰Р°РµРјСЃСЏ Рє РѕСЃРЅРѕРІРЅРѕР№ Р±Р°Р·Рµ РґР°РЅРЅС‹С…
        $this->switchToMainDatabase();

        event(new Registered($user));

        Auth::login($user);

        return redirect('/email/verify');
    }
    
    /**
     * РџРѕРєР°Р·Р°С‚СЊ С„РѕСЂРјСѓ РІС…РѕРґР°.
     */
    public function showLoginForm()
    {
        return view('auth.login');
    }

    /**
     * РћР±СЂР°Р±РѕС‚Р°С‚СЊ Р·Р°РїСЂРѕСЃ РЅР° РІС…РѕРґ.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            return redirect()->intended('/');
        }

        return back()->withErrors([
            'email' => 'РџСЂРµРґРѕСЃС‚Р°РІР»РµРЅРЅС‹Рµ СѓС‡РµС‚РЅС‹Рµ РґР°РЅРЅС‹Рµ РЅРµРІРµСЂРЅС‹.',
        ])->onlyInput('email');
    }

    /**
     * Р’С‹Р№С‚Рё РёР· СЃРёСЃС‚РµРјС‹.
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }

    /**
     * РџРµСЂРµРєР»СЋС‡РёС‚СЊСЃСЏ РЅР° Р±Р°Р·Сѓ РґР°РЅРЅС‹С… С‚РµРЅР°РЅС‚Р°.
     */
    private function switchToTenantDatabase($dbName)
    {
        DB::purge('tenant');
        Config::set('database.connections.tenant.database', $dbName);
        DB::reconnect('tenant');
    }

    /**
     * РџРµСЂРµРєР»СЋС‡РёС‚СЊСЃСЏ РЅР° РѕСЃРЅРѕРІРЅСѓСЋ Р±Р°Р·Сѓ РґР°РЅРЅС‹С….
     */
    private function switchToMainDatabase()
    {
        DB::purge('mysql');
        DB::reconnect('mysql');
    }
}
