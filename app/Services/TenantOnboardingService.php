<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class TenantOnboardingService
{
    /**
     * Onboard a new tenant from scratch.
     *
     * @param array $data
     * @return Tenant
     * @throws ValidationException
     */
    public function onboard(array $data): Tenant
    {
        $subdomain = strtolower(trim($data['subdomain']));
        
        // Basic subdomain safety check
        if (!preg_match('/^[a-z0-9\-]+$/', $subdomain)) {
            throw ValidationException::withMessages([
                'subdomain' => ['The subdomain format is invalid. Use lowercase letters, numbers, and dashes only.'],
            ]);
        }

        // Check if tenant already exists
        if (Tenant::where('subdomain', $subdomain)->exists() || Tenant::where('id', $subdomain)->exists()) {
            throw ValidationException::withMessages([
                'subdomain' => ['This subdomain is already taken.'],
            ]);
        }

        // 1. Create the tenant in the central database
        $tenant = Tenant::create([
            'id' => $subdomain,
            'name' => $data['name'],
            'subdomain' => $subdomain,
            'database_name' => 'tenant_' . $subdomain,
            'status' => 'active',
            'plan_id' => $data['plan_id'] ?? null,
            'trial_ends_at' => isset($data['trial_days']) ? now()->addDays((int)$data['trial_days']) : null,
        ]);

        try {
            // 2. Create the domain mappings for the tenant across all central domains
            $centralDomains = config('tenancy.central_domains', []);
            foreach ($centralDomains as $centralDomain) {
                $cleanCentralDomain = explode(':', $centralDomain)[0];
                if (!empty($cleanCentralDomain)) {
                    $domain = $subdomain . '.' . $cleanCentralDomain;
                    if (!$tenant->domains()->where('domain', $domain)->exists()) {
                        $tenant->domains()->create([
                            'domain' => $domain,
                        ]);
                    }
                }
            }

            // 3. Switch context to the new tenant's database
            tenancy()->initialize($tenant);

            // 4. Resolve the admin role inside the tenant DB
            $adminRole = DB::table('roles')->where('slug', 'admin')->first();
            $adminRoleId = $adminRole ? $adminRole->id : null;

            // 5. Create the Tenant Owner (Admin user) inside the tenant database
            User::create([
                'name' => $data['admin_name'],
                'email' => $data['admin_email'],
                'password' => Hash::make($data['admin_password']),
                'role_id' => $adminRoleId,
                'role' => 'admin',
                'is_active' => true,
            ]);

            // 6. Seed custom settings tailored to the tenant
            Setting::create([
                'platform_name' => $data['name'],
                'support_email' => $data['admin_email'],
                'support_phone' => $data['admin_phone'] ?? '+966 50 123 4567',
                'platform_description' => 'منصة تعليمية متكاملة خاصة بـ ' . $data['name'],
                'block_devtools' => false,
                'default_currency' => 'USD',
            ]);

        } catch (\Throwable $e) {
            Log::error('Tenant onboarding database seeding failed, rolling back tenant: ' . $e->getMessage(), [
                'tenant_id' => $tenant->id,
                'trace' => $e->getTraceAsString(),
            ]);

            // Clean up the tenant and its database to act as a rollback
            try {
                // Ensure tenancy context returns to central app before deleting the tenant
                if (tenancy()->initialized) {
                    tenancy()->end();
                }
                $tenant->delete();
            } catch (\Throwable $rollbackEx) {
                Log::error('Failed to clean up tenant after onboarding failure: ' . $rollbackEx->getMessage());
            }

            throw $e;
        } finally {
            // Ensure context returns to central app
            if (tenancy()->initialized) {
                tenancy()->end();
            }
        }

        return $tenant;
    }
}
