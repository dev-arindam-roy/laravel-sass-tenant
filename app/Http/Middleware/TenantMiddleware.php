<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Tenant;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class TenantMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // Extract the subdomain from the request
        $host = $request->getHost(); // e.g., myshop1.local.com
        $subdomain = explode('.', $host)[0]; // Extract 'myshop1'

        // Fetch tenant details based on the subdomain
        $tenant = Tenant::where('shop_name', $subdomain)->first();

        if (!$tenant) {
            abort(404, 'Tenant not found.');
        }

        // Set the database dynamically
        Config::set('database.connections.tenant.database', $tenant->database);
        DB::purge('tenant'); // Clear the connection cache
        DB::reconnect('tenant'); // Reconnect to the tenant database

        return $next($request);
    }
}
