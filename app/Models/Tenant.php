<?php

namespace App\Models;

use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;

class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id',
        'name',
        'subdomain',
        'database_name',
        'status',
        'plan_id',
        'trial_ends_at',
        'data',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'trial_ends_at' => 'datetime',
        'data' => 'array',
    ];

    /**
     * Check if the tenant is active.
     *
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Check if the tenant's trial is active.
     *
     * @return bool
     */
    public function isTrial(): bool
    {
        if (is_null($this->trial_ends_at)) {
            return false;
        }

        return $this->trial_ends_at->isFuture();
    }

    /**
     * Overrides the default method to specify a custom database name for the tenant.
     * If the database_name column is populated, use it. Otherwise, fallback to the default template.
     *
     * @return string
     */
    public function getDatabaseName(): string
    {
        return $this->database_name ?? 'tenant_' . $this->id;
    }

    /**
     * Tell the package which custom columns to map directly to database fields
     * rather than putting them into the 'data' JSON column.
     *
     * @return array
     */
    public static function getCustomColumns(): array
    {
        return [
            'id',
            'name',
            'subdomain',
            'database_name',
            'status',
            'plan_id',
            'trial_ends_at',
        ];
    }
}
