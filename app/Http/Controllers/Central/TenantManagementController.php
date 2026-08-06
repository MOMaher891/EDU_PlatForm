<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\TenantOnboardingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TenantManagementController extends Controller
{
    protected TenantOnboardingService $onboardingService;

    /**
     * Inject the Onboarding Service.
     */
    public function __construct(TenantOnboardingService $onboardingService)
    {
        $this->onboardingService = $onboardingService;
    }

    /**
     * Display a listing of the tenants.
     */
    public function index()
    {
        $tenants = Tenant::with('domains')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('admin.tenants.index', compact('tenants'));
    }

    /**
     * Show the form for onboarding a new tenant.
     */
    public function create()
    {
        return view('admin.tenants.create');
    }

    /**
     * Store a newly created tenant.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'subdomain' => 'required|string|alpha_dash|max:50',
            'admin_name' => 'required|string|max:100',
            'admin_email' => 'required|email|max:100',
            'admin_password' => 'required|string|min:8|confirmed',
            'admin_phone' => 'nullable|string|max:20',
            'trial_days' => 'nullable|integer|min:0',
        ]);

        try {
            $this->onboardingService->onboard($request->all());

            return redirect()
                ->route('central.admin.tenants.index')
                ->with('success', 'Tenant platform created successfully with automated database provisioning.');
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', 'Failed to onboard tenant: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Toggle status (Suspend / Activate) of the tenant.
     */
    public function toggleStatus(Tenant $tenant)
    {
        $newStatus = $tenant->status === 'active' ? 'suspended' : 'active';
        $tenant->update(['status' => $newStatus]);

        $message = $newStatus === 'active' 
            ? "Tenant '{$tenant->name}' has been activated successfully." 
            : "Tenant '{$tenant->name}' has been suspended successfully.";

        return redirect()->back()->with('success', $message);
    }

    /**
     * Remove (Delete / Archive) the tenant and its database.
     */
    public function destroy(Tenant $tenant)
    {
        try {
            // Under Stancl Tenancy, deleting the Tenant model automatically triggers Database deletion
            $tenant->delete();

            return redirect()
                ->route('central.admin.tenants.index')
                ->with('success', "Tenant platform and database deleted successfully.");
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', 'Failed to delete tenant: ' . $e->getMessage());
        }
    }

    /**
     * Generate a secure single-use token and redirect the Super Admin to log in as the Tenant Admin.
     */
    public function impersonate(Tenant $tenant)
    {
        if ($tenant->status !== 'active') {
            return redirect()->back()->with('error', 'Cannot impersonate a suspended tenant.');
        }

        $tenantAdminUser = null;

        try {
            // 1. Initialize tenancy context to read tenant users
            tenancy()->initialize($tenant);

            // Find first tenant user with 'admin' role slug or 'admin' role string
            $tenantAdminUser = \App\Models\User::whereHas('role', function ($query) {
                $query->where('slug', 'admin');
            })->orWhere('role', 'admin')->first();

            // End tenancy context to return to central DB
            tenancy()->end();

        } catch (\Exception $e) {
            tenancy()->end();
            return redirect()->back()->with('error', 'Failed to read tenant database: ' . $e->getMessage());
        }

        if (!$tenantAdminUser) {
            return redirect()->back()->with('error', 'No administrator user was found for this tenant.');
        }

        // 2. Generate secure token
        $token = Str::random(60);

        // 3. Save token in central table
        DB::table('impersonation_tokens')->insert([
            'token' => $token,
            'tenant_id' => $tenant->id,
            'tenant_user_id' => $tenantAdminUser->id,
            'super_admin_id' => auth()->id(),
            'expires_at' => now()->addMinutes(2), // Token valid for 2 minutes
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 4. Redirect to the tenant domain login route
        $domain = $tenant->domains()->first();
        if (!$domain) {
            return redirect()->back()->with('error', 'No domain mappings found for this tenant.');
        }

        $protocol = request()->secure() ? 'https://' : 'http://';
        $redirectUrl = $protocol . $domain->domain . route('impersonate.login', ['token' => $token], false);

        return redirect()->away($redirectUrl);
    }
}
