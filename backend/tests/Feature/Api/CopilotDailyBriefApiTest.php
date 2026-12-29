<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\Tenant;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TenantTestCase;

/** ERP Copilot: GET /api/v1/copilot/brief, yesterday against a usual day plus what needs attention. */
final class CopilotDailyBriefApiTest extends TenantTestCase
{
    private const URL = '/api/v1/copilot/brief';

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-15 12:00:00'); // Tuesday; yesterday is Monday the 14th
        $this->tenant = $this->createTenant();
    }

    private function invoice(string $date, string $total, string $remaining = '0.000', ?int $storeId = null, ?Customer $customer = null): void
    {
        $this->inTenant($this->tenant, function () use ($date, $total, $remaining, $storeId, $customer): void {
            $customer ??= Customer::query()->firstOrCreate(['phone' => '01011111111'], ['name' => 'علي']);
            Invoice::create([
                'invoice_number' => 'INV-'.Str::random(8), 'store_id' => $storeId ?? $this->tenantStore($this->tenant)->id, 'customer_id' => $customer->id,
                'user_id' => $this->tenantAdmin($this->tenant)->id, 'invoice_date' => $date, 'subtotal' => $total, 'discount_amount' => '0.000',
                'net_total' => $total, 'paid_amount' => bcsub($total, $remaining, 3), 'remaining_amount' => $remaining,
                'status' => 'confirmed', 'payment_type' => 'cash', 'payment_method' => 'cash',
            ]);
        });
    }

    private function usualMondays(string $total = '1000.000'): void
    {
        foreach (['2026-12-07', '2026-11-30', '2026-11-23'] as $date) {
            $this->invoice($date, $total);
        }
    }

    private function brief(?array $headers = null): TestResponse
    {
        return $this->getJson(self::URL, $headers ?? $this->tenantHeaders($this->tenant));
    }

    /** @return array<string, array<string, mixed>> lines by key */
    private function lines(?array $headers = null): array
    {
        return array_column($this->brief($headers)->assertOk()->json('data.lines'), null, 'key');
    }

    public function test_a_weak_day_is_compared_with_the_same_weekday_and_no_model_is_called(): void
    {
        Http::fake();
        $this->usualMondays();
        $this->invoice('2026-12-13', '9000.000'); // a Sunday does not count
        $this->invoice('2026-12-14', '600.000');

        $this->brief()->assertOk()->assertJsonPath('data.date', '2026-12-14');
        $this->assertSame([
            'key' => 'sales_down', 'tone' => 'warn',
            'money' => ['amount' => '600.000', 'usual' => '1000.000'],
            'params' => ['invoices' => 1, 'percent' => '40'],
        ], $this->lines()['sales_down']);
        Http::assertNothingSent();
    }

    public function test_a_strong_and_an_ordinary_day(): void
    {
        $this->usualMondays();
        $this->invoice('2026-12-14', '1100.000');
        $this->assertSame('info', $this->lines()['sales_usual']['tone']);

        $this->invoice('2026-12-14', '400.000');
        $this->assertSame('50', $this->lines()['sales_up']['params']['percent']);
    }

    public function test_without_enough_history_nothing_is_called_usual(): void
    {
        $this->invoice('2026-12-07', '1000.000');
        $this->invoice('2026-12-14', '100.000');

        $this->assertArrayHasKey('sales', $this->lines());
    }

    public function test_a_day_without_sales_is_a_warning_only_when_sales_are_usual(): void
    {
        $this->assertSame('info', $this->lines()['sales_none']['tone']);
        $this->usualMondays();
        $this->assertSame('warn', $this->lines()['sales_none']['tone']);
    }

    public function test_debts_older_than_sixty_days(): void
    {
        $customer = $this->inTenant($this->tenant, function (): Customer {
            $customer = Customer::query()->create(['name' => 'منى', 'phone' => '01022222222', 'is_active' => true]);
            $customer->forceFill(['current_balance' => '700.000'])->saveQuietly();

            return $customer;
        });
        $this->invoice('2026-09-01', '500.000', '500.000', null, $customer);
        $this->invoice('2026-12-10', '200.000', '200.000', null, $customer);

        $this->assertSame(['amount' => '500.000', 'total' => '700.000'], $this->lines()['old_debts']['money']);
    }

    public function test_items_that_ran_out_are_hidden_from_a_user_who_may_not_see_items(): void
    {
        $this->inTenant($this->tenant, function (): void {
            foreach (['خلصان' => '0.000', 'قرب' => '2.000', 'كتير' => '900.000'] as $name => $stock) {
                Item::query()->create(['code' => Str::random(8), 'name' => $name, 'unit' => 'قطعة', 'cost_price' => '1.000', 'selling_price' => '2.000', 'min_stock_level' => '5.000', 'current_stock' => $stock, 'is_active' => true]);
            }
        });

        $this->assertSame(['count' => 1, 'low' => 2, 'names' => 'خلصان'], $this->lines()['stock_out']['params']);
        $viewer = $this->createTenantUser($this->tenant, null, ['reports.view']);
        $this->assertArrayNotHasKey('stock_out', $this->lines($this->tenantHeaders($this->tenant, $viewer)));
    }

    public function test_only_an_expense_day_above_two_months_of_days_is_unusual(): void
    {
        $expense = fn (string $date, string $amount) => $this->inTenant($this->tenant, fn () => Expense::query()->create([
            'expense_number' => 'EXP-'.Str::random(6), 'category' => 'rent', 'title' => 'x', 'amount' => $amount, 'expense_date' => $date,
            'payment_method' => 'cash', 'user_id' => $this->tenantAdmin($this->tenant)->id, 'store_id' => $this->tenantStore($this->tenant)->id,
        ]));
        $expense('2026-11-01', '5000.000');
        $expense('2026-12-01', '5000.000');
        $expense('2026-12-14', '5000.000');
        $this->assertArrayNotHasKey('expenses_high', $this->lines());

        $expense('2026-12-14', '1.000');
        $this->assertSame(['amount' => '5001.000'], $this->lines()['expenses_high']['money']);
    }

    public function test_guest_cashier_and_other_tenant_are_refused(): void
    {
        $this->brief($this->tenantGuestHeaders($this->tenant))->assertUnauthorized();
        $this->brief($this->tenantHeaders($this->tenant, $this->createTenantUser($this->tenant, 'cashier')))->assertForbidden();

        $other = $this->createTenant();
        $this->brief([...$this->tenantHeaders($this->tenant), 'Authorization' => 'Bearer '.$this->tenantToken($other)])->assertUnauthorized();
    }
}
