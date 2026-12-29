<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Item;
use App\Models\Plan;
use App\Models\Tenant;
use Database\Seeders\Catalog\FeatureCatalog;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TenantTestCase;

/**
 * GET /reports/top-items?sort_by=: the ranking covers EVERY item sold in the period. It used to be
 * the top 20 by revenue only, so a cheap best seller never reached a "most sold" list.
 */
final class TopItemsRankingApiTest extends TenantTestCase
{
    private function seedSales(Tenant $tenant): void
    {
        $this->inTenant($tenant, function () use ($tenant): void {
            $customer = Customer::query()->create(['name' => 'علي', 'phone' => '01011111111']);
            $invoice = Invoice::create([
                'invoice_number' => 'INV-TOP-1', 'store_id' => $this->tenantStore($tenant)->id, 'customer_id' => $customer->id,
                'user_id' => $this->tenantAdmin($tenant)->id, 'invoice_date' => '2026-03-10', 'subtotal' => '0.000',
                'discount_amount' => '0.000', 'net_total' => '0.000', 'paid_amount' => '0.000', 'remaining_amount' => '0.000',
                'status' => 'confirmed', 'payment_type' => 'cash', 'payment_method' => 'cash',
            ]);
            // 20 expensive items fill the whole top 20 by revenue, one piece each, one pound profit.
            for ($i = 1; $i <= 20; $i++) {
                $this->line($invoice, "غالي {$i}", '1.000', '1000.000', '999.000');
            }
            $this->line($invoice, 'الأكتر مبيعاً', '90.000', '1.000', '0.900');
            $this->line($invoice, 'الأكتر ربحاً', '2.000', '100.000', '10.000');
        });
    }

    private function line(Invoice $invoice, string $name, string $qty, string $price, string $cost): void
    {
        $item = Item::query()->create(['code' => Str::random(8), 'name' => $name, 'unit' => 'قطعة', 'cost_price' => $cost, 'selling_price' => $price, 'current_stock' => '0.000', 'is_active' => true]);
        InvoiceItem::create([
            'invoice_id' => $invoice->id, 'item_id' => $item->id, 'quantity' => $qty, 'unit_price' => $price,
            'cost_price' => $cost, 'total_price' => bcmul($qty, $price, 3), 'discount_amount' => '0.000',
        ]);
    }

    private function top(Tenant $tenant, string $query = ''): TestResponse
    {
        return $this->getJson('/api/v1/reports/top-items?period=custom&from=2026-03-01&to=2026-03-31'.$query, $this->tenantHeaders($tenant));
    }

    public function test_quantity_and_profit_rank_items_outside_the_top_20_by_revenue(): void
    {
        $tenant = $this->createTenant();
        $this->seedSales($tenant);

        $this->top($tenant, '&sort_by=quantity')->assertOk()
            ->assertJsonPath('ranked_by', 'quantity')
            ->assertJsonPath('top_items.0.name', 'الأكتر مبيعاً')
            ->assertJsonPath('top_items.0.total_qty', '90.000')
            ->assertJsonPath('top_items.1.name', 'الأكتر ربحاً')
            ->assertJsonCount(20, 'top_items');
        $this->top($tenant, '&sort_by=profit')->assertOk()
            ->assertJsonPath('ranked_by', 'profit')
            ->assertJsonPath('top_items.0.name', 'الأكتر ربحاً')
            ->assertJsonPath('top_items.0.profit', '180.000')
            ->assertJsonPath('top_items.1.name', 'الأكتر مبيعاً');
    }

    public function test_the_default_ranking_is_still_revenue(): void
    {
        $tenant = $this->createTenant();
        $this->seedSales($tenant);

        $names = array_column($this->top($tenant)->assertOk()->assertJsonPath('ranked_by', 'revenue')->json('top_items'), 'name');
        $this->assertCount(20, $names);
        $this->assertNotContains('الأكتر مبيعاً', $names);
    }

    public function test_an_unknown_ranking_is_refused(): void
    {
        $this->top($this->createTenant(), '&sort_by=cost')->assertUnprocessable()->assertJsonValidationErrors('sort_by');
    }

    public function test_without_reports_advanced_the_profit_order_is_not_revealed(): void
    {
        $slug = 'top-'.Str::lower(Str::random(10));
        $plan = Plan::query()->create([
            'name' => $slug, 'slug' => $slug, 'price_monthly' => '499.000', 'price_yearly' => '4990.000',
            'features' => array_merge(array_fill_keys(FeatureCatalog::keys(), true), ['reports.advanced' => false]),
            'max_users' => null, 'max_stores' => null, 'max_warehouses' => null, 'max_vans' => null,
            'max_items' => null, 'is_active' => true, 'sort_order' => 1,
        ]);
        $tenant = $this->createTenant(['plan_id' => $plan->id, 'status' => 'active']);
        $this->seedSales($tenant);

        $this->top($tenant, '&sort_by=profit')->assertOk()
            ->assertJsonPath('ranked_by', 'revenue')
            ->assertJsonMissingPath('top_items.0.profit');

        // The copilot analytics layer follows the same rule: no cost, no profit per item.
        $analytics = '/api/v1/copilot/analytics/sales?period=custom&from=2026-03-01&to=2026-03-31&metrics=';
        $headers = $this->tenantHeaders($tenant);
        $this->getJson($analytics.'gross_profit&group_by=item', $headers)->assertForbidden();
        $this->getJson($analytics.'gross_profit&item_id=1', $headers)->assertForbidden();
        $this->getJson($analytics.'cost', $headers)->assertForbidden();
        $this->getJson($analytics.'gross_profit&group_by=month', $headers)->assertOk();
        $this->getJson($analytics.'quantity,revenue&group_by=item', $headers)->assertOk();
    }

    public function test_a_user_who_may_not_see_costs_gets_no_profit_per_item_in_any_report(): void
    {
        $tenant = $this->createTenant();
        $this->seedSales($tenant);
        $period = '?period=custom&from=2026-03-01&to=2026-03-31';
        $rows = fn (string $uri, string $key, array $headers): array => $this->getJson('/api/v1/reports/'.$uri, $headers)->assertOk()->json($key);
        $viewer = $this->tenantHeaders($tenant, $this->createTenantUser($tenant, null, ['reports.view']));
        $admin = $this->tenantHeaders($tenant);

        foreach (['top-items' => 'top_items.0', 'items' => 'data.0', 'comprehensive' => 'item_profits.0'] as $report => $row) {
            $this->assertArrayHasKey('profit', $rows($report.$period, $row, $admin), $report);
            $this->assertSame([], array_intersect(['profit', 'margin', 'total_cogs', 'gross_cogs', 'returned_cogs'], array_keys($rows($report.$period, $row, $viewer))), $report);
        }
        $this->assertArrayNotHasKey('profit', $rows('items'.$period, 'totals', $viewer));
        $this->getJson('/api/v1/reports/top-items'.$period.'&sort_by=profit', $viewer)->assertOk()->assertJsonPath('ranked_by', 'revenue');
    }
}
