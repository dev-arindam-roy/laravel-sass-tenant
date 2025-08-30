<?php

use Illuminate\Support\Facades\Route;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Http\Request;

Route::get('/', function() {
    $databaseName = 'tenant_shop1';
    DB::statement("DROP DATABASE `$databaseName`");
});

Route::get('/register-shop', function (Request $request) {
    
    $shopName = 'shop1';
    $databaseName = 'tenant_' . $shopName;
    $domain = "{$shopName}.tenant.com";

    // Create tenant entry
    $tenant = Tenant::create([
        'shop_name' => $shopName,
        'database' => $databaseName,
        'domain' => $domain,
    ]);

    // Create the new database dynamically
    DB::statement("CREATE DATABASE {$databaseName}");

    // Run migrations for the new tenant database
    Config::set('database.connections.tenant.database', $databaseName);
    DB::purge('tenant');
    DB::reconnect('tenant');

    // Run migrations for the tenant
    Artisan::call('migrate', [
        '--database' => 'tenant',
        '--path' => 'database/migrations',
        '--force' => true,
    ]);

    // Redirect user to their new subdomain dashboard
    return redirect("http://{$domain}/dashboard");
});

Route::middleware(['tenant'])->group(function () {
    Route::get('/dashboard', function () {
        return "Welcome to " . DB::connection('tenant')->getDatabaseName();
    });
});
