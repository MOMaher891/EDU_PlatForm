<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SuperAdminMiddleware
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
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $host = $request->getHost();
        $centralDomains = config('tenancy.central_domains', []);
        if (!in_array($host, $centralDomains)) {
            abort(Response::HTTP_NOT_FOUND, 'Central admin panel only accessible on central domains.');
        }

        if (!auth()->user()->isSuperAdmin()) {
            abort(Response::HTTP_FORBIDDEN, 'You do not have permission to access the central admin panel.');
        }

        return $next($request);
    }
}
