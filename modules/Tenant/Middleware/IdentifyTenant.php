<?php

namespace Modules\Tenant\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Modules\Tenant\Models\Tenant;

class IdentifyTenant
{
    public function handle(Request $request, Closure $next)
    {
        // ✅ 1. Get host from request
        $host = $request->getHost();
        $host = explode(':', $host)[0]; // Remove port

        Log::info('IdentifyTenant - Host:', ['host' => $host]);

        // ✅ 2. Try to find tenant by custom domain or domain
        $tenant = Tenant::where('domain', $host)
            ->orWhere('custom_domain', $host)
            ->first();

        // ✅ 3. If not found, try subdomain
        if (!$tenant && str_contains($host, '.')) {
            $subdomain = explode('.', $host)[0];
            $tenant = Tenant::where('domain', $subdomain)->first();
            Log::info('IdentifyTenant - Trying subdomain:', ['subdomain' => $subdomain]);
        }

        if (!$tenant) {
            Log::error('IdentifyTenant - Tenant not found for host:', ['host' => $host]);
            return response()->json([
                'success' => false,
                'message' => 'Store not found'
            ], 404);
        }

        Log::info('IdentifyTenant - Tenant found:', [
            'id' => $tenant->id,
            'name' => $tenant->name,
            'domain' => $tenant->domain
        ]);

        // ✅ 4. Check if tenant is active
        if (!$tenant->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Store is currently inactive'
            ], 403);
        }

        // ✅ 5. Store tenant in container
        app()->instance('tenant', $tenant);
        view()->share('currentTenant', $tenant);
        $request->merge(['tenant_id' => $tenant->id]);

        return $next($request);
    }
}
