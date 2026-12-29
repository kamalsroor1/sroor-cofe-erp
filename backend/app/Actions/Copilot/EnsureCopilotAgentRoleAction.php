<?php

declare(strict_types=1);

namespace App\Actions\Copilot;

use Spatie\Permission\Contracts\Role as RoleContract;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * ERP Copilot: the read-only role of a dedicated copilot user (used by the copilot's CLI and evals;
 * the in-app assistant uses the asking user's own token). Runs inside the tenant; safe to repeat:
 * it always resets the role to exactly these permissions.
 */
final class EnsureCopilotAgentRoleAction
{
    public const ROLE = 'ai_agent';

    /** @var list<string> */
    public const PERMISSIONS = ['reports.view', 'items.view', 'items.view_cost'];

    public function execute(): RoleContract
    {
        $role = Role::findOrCreate(self::ROLE, 'web');
        $role->syncPermissions(self::PERMISSIONS);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $role;
    }
}
