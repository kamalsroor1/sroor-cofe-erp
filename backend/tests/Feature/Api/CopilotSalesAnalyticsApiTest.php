<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Item;
use App\Models\Store;
use App\Models\Tenant;
use Illuminate\Testing\TestResponse;
use Tests\TenantTestCase;

/**
 * ERP Copilot analytics layer: GET /api/v1/copilot/analytics/sales aggregates sales lines with a
 * closed vocabulary, the reports' period rules, store scope and permissions.
 */
final class CopilotSalesAnalyticsApiTest extends TenantTestCase
{
    private const URL = '/api/v1/copilot/analytics/sales';

    private const FROM = '2026-03-01';

    private const TO = '2026-03-31';

    private Tenant $tenant;

    /** @var array<string, int> */
    private array $ids = [];

    private int $invoiceSeq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant();
        $storeId = (int) $this->tenantStore($this->tenant)->id;

        $this->ids = $this->inTenant($this->tenant, function () use ($storeId): array {
            $audio = Category::query()->create(['name' => 'سماعات', 'is_active' => true]);
            $power = Category::query()->create(['name' => 'شواحن', 'is_active' => true]);
            $headset = Item::query()->create(['code' => 'AN-1', 'name' => 'سماعة', 'unit' => 'قطعة', 'category_id' => $audio->id, 'cost_price' => '60.000', 'selling_price' => '100.000', 'current_stock' => '0.000', 'is_active' => true]);
            $charger = Item::query()->create(['code' => 'AN-2', 'name' => 'شاحن', 'unit' => 'قطعة', 'category_id' => $power->id, 'cost_price' => '20.000', 'selling_price' => '50.000', 'current_stock' => '0.000', 'is_active' => true]);
            $ali = Customer::query()->create(['name' => 'علي', 'phone' => '01011111111']);
            $mona = Customer::query()->create(['name' => 'منى', 'phone' => '01022222222']);
            $other = Store::query()->create(['name' => 'فرع تاني', 'code' => 'AN-B', 'type' => 'retail', 'is_main' => false, 'is_active' => true]);

            return [
                'store' => $storeId, 'other_store' => (int) $other->id, 'audio' => (int) $audio->id, 'power' => (int) $power->id,
                'headset' => (int) $headset->id, 'charger' => (int) $charger->id, 'ali' => (int) $ali->id, 'mona' => (int) $mona->id,
            ];
        });

        $i = $this->ids;
        // Ali: 3 headsets (Sunday 1 Mar) + 2 chargers (Monday 2 Mar). Mona: 10 chargers (Monday 2 Mar).
        $this->sale($i['ali'], '2026-03-01', [[$i['headset'], '3.000', '100.000', '60.000']]);
        $this->sale($i['ali'], '2026-03-02', [[$i['charger'], '2.000', '50.000', '20.000']]);
        $this->sale($i['mona'], '2026-03-02', [[$i['charger'], '10.000', '50.000', '20.000']], 'instapay');

        // Never counted: cancelled, soft-deleted invoice, deleted line, outside the period, other branch.
        $this->sale($i['mona'], '2026-03-03', [[$i['headset'], '50.000', '100.000', '60.000']], 'cash', 'cancelled');
        $deleted = $this->sale($i['mona'], '2026-03-03', [[$i['headset'], '40.000', '100.000', '60.000']]);
        $this->inTenant($this->tenant, fn () => Invoice::query()->findOrFail($deleted)->delete());
        $withDeletedLine = $this->sale($i['ali'], '2026-03-04', [[$i['headset'], '30.000', '100.000', '60.000']]);
        $this->inTenant($this->tenant, fn () => InvoiceItem::query()->where('invoice_id', $withDeletedLine)->first()?->delete());
        $this->sale($i['ali'], '2026-02-27', [[$i['headset'], '20.000', '100.000', '60.000']]);
        $this->sale($i['ali'], '2026-03-05', [[$i['headset'], '9.000', '100.000', '60.000']], 'cash', 'confirmed', $i['other_store']);
    }

    /** @param list<array{0: int, 1: string, 2: string, 3: string}> $lines item, qty, unit price, cost */
    private function sale(int $customerId, string $date, array $lines, string $method = 'cash', string $status = 'confirmed', ?int $storeId = null): int
    {
        $number = 'INV-AN-'.(++$this->invoiceSeq);
        $storeId ??= $this->ids['store'];

        return $this->inTenant($this->tenant, function () use ($customerId, $date, $lines, $method, $status, $storeId, $number): int {
            $total = '0.000';
            foreach ($lines as [, $qty, $price]) {
                $total = bcadd($total, bcmul($qty, $price, 3), 3);
            }
            $invoice = Invoice::create([
                'invoice_number' => $number, 'store_id' => $storeId, 'customer_id' => $customerId,
                'user_id' => $this->tenantAdmin($this->tenant)->id, 'invoice_date' => $date,
                'subtotal' => $total, 'discount_amount' => '0.000', 'net_total' => $total, 'paid_amount' => $total,
                'remaining_amount' => '0.000', 'status' => $status, 'payment_type' => 'cash', 'payment_method' => $method,
            ]);
            foreach ($lines as [$itemId, $qty, $price, $cost]) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id, 'item_id' => $itemId, 'quantity' => $qty, 'unit_price' => $price,
                    'cost_price' => $cost, 'total_price' => bcmul($qty, $price, 3), 'discount_amount' => '0.000',
                ]);
            }

            return (int) $invoice->id;
        });
    }

    /** @param array<string, string|int> $query */
    private function analytics(array $query, ?array $headers = null): TestResponse
    {
        $query += ['period' => 'custom', 'from' => self::FROM, 'to' => self::TO];

        return $this->getJson(self::URL.'?'.http_build_query($query), $headers ?? $this->tenantHeaders($this->tenant));
    }

    public function test_pieces_per_customer_with_exact_totals_and_exclusions(): void
    {
        $rows = $this->analytics(['group_by' => 'customer', 'metrics' => 'quantity,revenue,invoices,gross_profit'])
            ->assertOk()
            ->assertJsonPath('data.basis', 'sales_lines_before_invoice_discounts_and_returns')
            ->assertJsonPath('data.truncated', false)
            ->json('data.rows');

        $this->assertSame([
            ['customer' => ['id' => $this->ids['mona'], 'name' => 'منى'], 'quantity' => '10.000', 'revenue' => '500.000', 'invoices' => 1, 'gross_profit' => '300.000'],
            ['customer' => ['id' => $this->ids['ali'], 'name' => 'علي'], 'quantity' => '5.000', 'revenue' => '400.000', 'invoices' => 2, 'gross_profit' => '180.000'],
        ], $rows);
        $this->assertStringNotContainsString('0101', (string) json_encode($rows), 'no phone numbers');
    }

    public function test_totals_without_grouping(): void
    {
        $this->analytics(['metrics' => 'quantity,revenue,cost,customers'])
            ->assertOk()
            ->assertJsonPath('data.rows', [['quantity' => '15.000', 'revenue' => '900.000', 'cost' => '420.000', 'customers' => 2]]);
        $this->analytics(['metrics' => 'lines'])->assertOk()->assertJsonPath('data.rows', [['lines' => 3]]);
    }

    public function test_category_weekday_and_month_groupings(): void
    {
        $this->analytics(['group_by' => 'category', 'metrics' => 'revenue'])
            ->assertOk()
            ->assertJsonPath('data.rows', [
                ['category' => ['id' => $this->ids['power'], 'name' => 'شواحن'], 'revenue' => '600.000'],
                ['category' => ['id' => $this->ids['audio'], 'name' => 'سماعات'], 'revenue' => '300.000'],
            ]);

        $this->analytics(['group_by' => 'weekday', 'metrics' => 'invoices', 'direction' => 'asc'])
            ->assertOk()
            ->assertJsonPath('data.rows', [
                ['weekday' => ['number' => 1, 'name' => 'Sunday'], 'invoices' => 1],
                ['weekday' => ['number' => 2, 'name' => 'Monday'], 'invoices' => 2],
            ]);

        $this->analytics(['group_by' => 'month,customer', 'metrics' => 'quantity', 'limit' => 1])
            ->assertOk()
            ->assertJsonPath('data.truncated', true)
            ->assertJsonPath('data.rows', [['month' => '2026-03', 'customer' => ['id' => $this->ids['mona'], 'name' => 'منى'], 'quantity' => '10.000']]);
    }

    public function test_top_per_group_ranks_inside_each_first_dimension_value(): void
    {
        // Best customer of each day: every day is present, not only the overall top rows.
        $this->analytics(['group_by' => 'day,customer', 'metrics' => 'quantity', 'top_per_group' => 1])
            ->assertOk()
            ->assertJsonPath('data.top_per_group', 1)
            ->assertJsonPath('data.truncated', false)
            ->assertJsonPath('data.rows', [
                ['day' => '2026-03-01', 'customer' => ['id' => $this->ids['ali'], 'name' => 'علي'], 'quantity' => '3.000'],
                ['day' => '2026-03-02', 'customer' => ['id' => $this->ids['mona'], 'name' => 'منى'], 'quantity' => '10.000'],
            ]);

        $this->analytics(['group_by' => 'day', 'metrics' => 'quantity', 'top_per_group' => 1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('top_per_group');
        $this->analytics(['group_by' => 'day,customer', 'metrics' => 'quantity', 'top_per_group' => 6])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('top_per_group');
    }

    public function test_filters_narrow_the_lines(): void
    {
        $this->analytics(['metrics' => 'quantity', 'item_id' => $this->ids['charger']])->assertOk()->assertJsonPath('data.rows.0.quantity', '12.000');
        $this->analytics(['metrics' => 'quantity', 'payment_method' => 'instapay'])->assertOk()->assertJsonPath('data.rows.0.quantity', '10.000');
        $this->analytics(['metrics' => 'quantity', 'category_id' => $this->ids['audio'], 'customer_id' => $this->ids['ali']])->assertOk()->assertJsonPath('data.rows.0.quantity', '3.000');
    }

    public function test_store_scope_follows_the_active_store(): void
    {
        $admin = $this->tenantAdmin($this->tenant);
        $this->analytics(['metrics' => 'quantity'], $this->tenantHeaders($this->tenant, $admin, $this->ids['other_store']))
            ->assertOk()
            ->assertJsonPath('data.rows.0.quantity', '9.000');

        $viewer = $this->createTenantUser($this->tenant, null, ['reports.view']);
        $this->analytics(['metrics' => 'quantity'], $this->tenantHeaders($this->tenant, $viewer, $this->ids['other_store']))
            ->assertForbidden();
    }

    public function test_only_the_closed_vocabulary_is_accepted(): void
    {
        $this->analytics(['metrics' => 'quantity,password'])->assertUnprocessable()->assertJsonValidationErrors('metrics');
        $this->analytics(['metrics' => 'quantity;DROP TABLE invoices'])->assertUnprocessable()->assertJsonValidationErrors('metrics');
        $this->analytics(['group_by' => 'users'])->assertUnprocessable()->assertJsonValidationErrors('group_by');
        $this->analytics(['group_by' => 'customer,item,month'])->assertUnprocessable()->assertJsonValidationErrors('group_by');
        $this->analytics(['metrics' => 'quantity,revenue,cost,invoices,lines'])->assertUnprocessable()->assertJsonValidationErrors('metrics');
        $this->analytics(['metrics' => 'quantity', 'order_by' => 'revenue'])->assertUnprocessable()->assertJsonValidationErrors('order_by');
        $this->analytics(['limit' => 51])->assertUnprocessable()->assertJsonValidationErrors('limit');
        $this->analytics(['from' => '2025-01-01', 'to' => '2026-03-31'])->assertUnprocessable();
    }

    public function test_a_user_who_may_not_see_costs_gets_no_profit_per_item(): void
    {
        $viewer = $this->tenantHeaders($this->tenant, $this->createTenantUser($this->tenant, null, ['reports.view']));

        $this->analytics(['metrics' => 'revenue,gross_profit', 'group_by' => 'item'], $viewer)->assertForbidden();
        $this->analytics(['metrics' => 'cost', 'group_by' => 'item'], $viewer)->assertForbidden();
        $this->analytics(['metrics' => 'revenue', 'group_by' => 'item'], $viewer)->assertOk();
    }

    public function test_guest_and_users_without_reports_view_are_refused(): void
    {
        $this->getJson(self::URL, $this->tenantGuestHeaders($this->tenant))->assertUnauthorized();
        $cashier = $this->createTenantUser($this->tenant, 'cashier');
        $this->analytics(['metrics' => 'quantity'], $this->tenantHeaders($this->tenant, $cashier))->assertForbidden();
    }

    public function test_another_tenant_sees_only_its_own_sales(): void
    {
        $other = $this->createTenant();
        $this->analytics(['metrics' => 'quantity'], $this->tenantHeaders($other))->assertOk()->assertJsonPath('data.rows.0.quantity', '0.000');

        $this->getJson(self::URL.'?metrics=quantity', [
            'Accept' => 'application/json',
            'X-Tenant' => (string) $this->tenant->getTenantKey(),
            'Authorization' => 'Bearer '.$this->tenantToken($other),
        ])->assertUnauthorized();
    }
}
