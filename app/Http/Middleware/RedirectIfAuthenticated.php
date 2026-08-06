<?php

namespace App\Http\Middleware;

use App\Providers\RouteServiceProvider;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RedirectIfAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @param  string|null  ...$guards
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next, ...$guards)
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                $user = Auth::user();
                
                $host = $request->getHost();
                $centralDomains = config('tenancy.central_domains', []);
                $isCentral = in_array($host, $centralDomains);

                if ($isCentral) {
                    if ($user->isAdmin()) {
                        return redirect()->route('central.admin.dashboard');
                    }
                    Auth::logout();
                    return redirect()->route('central.login')->with('error', 'Unauthorized access to central dashboard.');
                }

                // Redirect based on user role in tenant domain
                if ($user->isAdmin()) {
                    return redirect()->route('admin.dashboard');
                }

                switch ($user->role) {
                    case 'instructor':
                        return redirect()->route('instructor.dashboard');
                    case 'student':
                    default:
                        return redirect()->route('student.dashboard');
                }
            }
        }

        return $next($request);
    }
}
