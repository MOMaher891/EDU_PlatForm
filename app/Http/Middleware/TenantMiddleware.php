<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Tenant;
use Symfony\Component\HttpFoundation\Response;

class TenantMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();
        $centralDomains = config('tenancy.central_domains', []);

        // Check if the current host is a central domain
        if (in_array($host, $centralDomains)) {
            abort(Response::HTTP_NOT_FOUND, 'Page not found.');
        }

        // Extract subdomain (e.g., "client.example.com" -> "client")
        $subdomain = $this->getSubdomain($host, $centralDomains);

        if (!$subdomain) {
            return $next($request); // Fallback to central domain processing
        }

        // Retrieve tenant by subdomain
        $tenant = Tenant::where('subdomain', $subdomain)->first();

        if (!$tenant) {
            abort(Response::HTTP_NOT_FOUND, 'Tenant platform not found.');
        }

        // Validate account status
        if (!$tenant->isActive()) {
            abort(Response::HTTP_FORBIDDEN, 'Your subscription is suspended or inactive. Please contact support.');
        }

        // Check trial status if a trial end date is defined
        if ($tenant->trial_ends_at && $tenant->trial_ends_at->isPast()) {
            abort(Response::HTTP_PAYMENT_REQUIRED, 'Your free trial period has expired. Please upgrade to a paid plan.');
        }

        // Initialize tenancy (Switches database connections, prefixes cache, overrides local storage)
        tenancy()->initialize($tenant);

        // Share the current tenant instance globally in the container for accessibility
        app()->instance('current_tenant', $tenant);

        return $next($request);
    }

    /**
     * Parse subdomain from the current host.
     *
     * @param string $host
     * @param array $centralDomains
     * @return string|null
     */
    protected function getSubdomain(string $host, array $centralDomains): ?string
    {
        if (in_array($host, $centralDomains)) {
            return null;
        }

        foreach ($centralDomains as $centralDomain) {
            if ($centralDomain === 'localhost' || $centralDomain === '127.0.0.1') {
                if (str_ends_with($host, '.' . $centralDomain)) {
                    return str_replace('.' . $centralDomain, '', $host);
                }
            } else {
                if (str_ends_with($host, '.' . $centralDomain)) {
                    return str_replace('.' . $centralDomain, '', $host);
                }
            }
        }

        // General fallback: extract the first segment (e.g., sub.domain.com -> sub)
        $parts = explode('.', $host);
        if (count($parts) > 2) {
            return $parts[0];
        }

        return null;
    }
}
