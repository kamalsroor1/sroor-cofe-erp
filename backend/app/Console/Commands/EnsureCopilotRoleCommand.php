<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Copilot\EnsureCopilotAgentRoleAction;
use App\Models\Tenant;
use Illuminate\Console\Command;

/** ERP Copilot: creates (or resets) the read-only `ai_agent` role in one shop. Creates no user. */
final class EnsureCopilotRoleCommand extends Command
{
    protected $signature = 'copilot:ensure-role {tenant : Tenant id}';

    public function __construct()
    {
        parent::__construct();

        $this->setDescription((string) __('console.copilot_role.description'));
    }

    public function handle(EnsureCopilotAgentRoleAction $action): int
    {
        $id = (string) $this->argument('tenant');
        $tenant = Tenant::query()->provisioned()->whereKey($id)->first();

        if (! $tenant instanceof Tenant) {
            $this->error((string) __('console.copilot_role.tenant_not_found', ['tenant' => $id]));

            return self::FAILURE;
        }

        $tenant->run(fn () => $action->execute());
        $this->info((string) __('console.copilot_role.done', [
            'role' => EnsureCopilotAgentRoleAction::ROLE,
            'permissions' => implode(', ', EnsureCopilotAgentRoleAction::PERMISSIONS),
        ]));

        return self::SUCCESS;
    }
}
