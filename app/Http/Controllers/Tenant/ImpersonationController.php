<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ImpersonationController extends Controller
{
    /**
     * Authenticate the impersonation token and log in the user on the tenant domain.
     */
    public function login(Request $request)
    {
        $token = $request->query('token');

        if (!$token) {
            return redirect('/')->with('error', 'Impersonation token is missing.');
        }

        $centralConnection = config('tenancy.database.central_connection', 'mysql');

        // 1. Find the token in the central database
        $tokenData = DB::connection($centralConnection)
            ->table('impersonation_tokens')
            ->where('token', $token)
            ->where('expires_at', '>', now())
            ->first();

        if (!$tokenData) {
            return redirect('/')->with('error', 'Impersonation token is invalid or has expired.');
        }

        // 2. Fetch the target tenant administrator user in the current tenant DB
        $user = User::find($tokenData->tenant_user_id);

        if (!$user) {
            return redirect('/')->with('error', 'Tenant administrator account was not found.');
        }

        // 3. Retrieve Super Admin user details from central database
        $superAdmin = DB::connection($centralConnection)
            ->table('users')
            ->where('id', $tokenData->super_admin_id)
            ->first();

        // 4. Log in the tenant user
        Auth::login($user);

        // 5. Store impersonator details in the tenant session
        session()->put('impersonator_id', $tokenData->super_admin_id);
        session()->put('impersonator_name', $superAdmin ? $superAdmin->name : 'Super Admin');

        // 6. Delete the single-use token from central database
        DB::connection($centralConnection)
            ->table('impersonation_tokens')
            ->where('token', $token)
            ->delete();

        // 7. Redirect to the tenant admin dashboard
        return redirect()->route('admin.dashboard')->with('success', 'Logged in successfully via Support Impersonation.');
    }

    /**
     * Terminate the impersonation session, log out, and redirect back to central dashboard.
     */
    public function leave()
    {
        // 1. Log out the current user on the tenant domain
        Auth::logout();

        // 2. Clear the impersonation indicators from session
        session()->forget(['impersonator_id', 'impersonator_name']);

        // 3. Construct and redirect to central dashboard URL
        $centralDomains = config('tenancy.central_domains', []);
        $centralDomain = $centralDomains[0] ?? 'localhost';
        
        $protocol = request()->secure() ? 'https://' : 'http://';
        $redirectUrl = $protocol . $centralDomain . '/admin/dashboard';

        return redirect()->away($redirectUrl);
    }
}
