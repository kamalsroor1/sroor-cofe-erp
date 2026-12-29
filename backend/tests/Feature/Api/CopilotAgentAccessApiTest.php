<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Actions\Copilot\EnsureCopilotAgentRoleAction;
use App\Models\Store;
use App\Models\Tenant;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\TenantTestCase;

/**
 * ERP Copilot (external AI agent, separate repo): it reads the ERP through the REST API as a
 * dedicated user holding a custom role with exactly the permissions below. The role comes
 * from `copilot:ensure-role`. This test locks the
 * contract the copilot relies on: every endpoint its MCP tools call answers 200, every write
 * is refused, and the token never reaches another tenant or an unassigned branch.
 */
final class CopilotAgentAccessApiTest extends TenantTestCase
{
    /** The GET endpoints behind the copilot's MCP tools (erp-copilot packages/mcp-server/src/tools.ts). */
    private const READ_ENDPOINTS = [
        '/api/v1/reports/summary?period=this_month',
        '/api/v1/reports/top-items?period=this_month',
        '/api/v1/reports/sales-by-category?period=this_month',
        '/api/v1/reports/customer-aging?period=this_month',
        '/api/v1/reports/customers?period=this_month',
        '/api/v1/copilot/analytics/sales?period=this_month&metrics=quantity&group_by=customer',
        '/api/v1/copilot/balances?party=customers&direction=they_owe_us',
        '/api/v1/copilot/balances?party=suppliers&direction=we_owe_them',
        '/api/v1/items/low-stock',
        '/api/v1/items?search=a&stock_status=all&per_page=10',
    ];

    public function test_agent_role_reads_every_copilot_endpoint(): void
    {
        $tenant = $this->createTenant();
        $headers = $this->tenantHeaders($tenant, $this->createAgent($tenant));

        foreach (self::READ_ENDPOINTS as $endpoint) {
            $this->getJson($endpoint, $headers)->assertOk();
        }
    }

    public function test_agent_role_cannot_write(): void
    {
        $tenant = $this->createTenant();
        $headers = $this->tenantHeaders($tenant, $this->createAgent($tenant));

        $writes = [
            '/api/v1/items' => ['name' => 'صنف', 'selling_price' => '10.000'],
            '/api/v1/invoices' => ['items' => []],
            '/api/v1/purchases' => ['items' => []],
            '/api/v1/expenses' => ['amount' => '10.000'],
            '/api/v1/pos/checkout' => ['items' => []],
        ];

        foreach ($writes as $endpoint => $payload) {
            $this->postJson($endpoint, $payload, $headers)->assertForbidden();
        }
    }

    public function test_agent_token_cannot_read_another_tenant(): void
    {
        $tenantA = $this->createTenant();
        $tenantB = $this->createTenant();
        $tokenA = $this->tenantToken($tenantA, $this->createAgent($tenantA));

        $this->getJson('/api/v1/reports/summary?period=this_month', [
            'Accept' => 'application/json',
            'X-Tenant' => (string) $tenantB->getTenantKey(),
            'Authorization' => 'Bearer '.$tokenA,
            'X-Store-Id' => (string) $this->tenantStore($tenantB)->id,
        ])->assertUnauthorized();
    }

    public function test_agent_cannot_read_a_branch_it_is_not_assigned_to(): void
    {
        $tenant = $this->createTenant();
        $agent = $this->createAgent($tenant);
        $otherStoreId = $this->inTenant($tenant, fn (): int => (int) Store::query()->create([
            'name' => 'فرع آخر',
            'code' => 'COPILOT-B',
            'type' => 'retail',
            'is_main' => false,
            'is_active' => true,
        ])->id);

        $this->getJson('/api/v1/reports/summary?period=this_month', $this->tenantHeaders($tenant, $agent, $otherStoreId))
            ->assertForbidden();
    }

    public function test_command_creates_the_role_and_resets_extra_permissions(): void
    {
        $tenant = $this->createTenant();
        $id = (string) $tenant->getTenantKey();
        $permissions = fn (): array => $this->inTenant($tenant, fn (): array => Role::findByName('ai_agent', 'web')->permissions()->pluck('name')->sort()->values()->all());

        $this->artisan('copilot:ensure-role', ['tenant' => $id])->assertSuccessful();
        $this->assertSame(['items.view', 'items.view_cost', 'reports.view'], $permissions());

        $this->inTenant($tenant, fn () => Role::findByName('ai_agent', 'web')->givePermissionTo('items.create'));
        $this->artisan('copilot:ensure-role', ['tenant' => $id])->assertSuccessful();
        $this->assertSame(['items.view', 'items.view_cost', 'reports.view'], $permissions());

        $this->artisan('copilot:ensure-role', ['tenant' => 'no-such-shop'])->assertFailed();
    }

    private function createAgent(Tenant $tenant): User
    {
        $this->inTenant($tenant, fn () => app(EnsureCopilotAgentRoleAction::class)->execute());

        return $this->createTenantUser($tenant, EnsureCopilotAgentRoleAction::ROLE);
    }
}
