<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Store;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Tests\TenantTestCase;

/**
 * ERP Copilot: GET /api/v1/copilot/balances answers "who owes whom" (لينا / علينا) for customers and
 * suppliers in both directions. The two ledgers have opposite signs; this locks each one's meaning.
 */
final class CopilotPartyBalancesApiTest extends TenantTestCase
{
    private const URL = '/api/v1/copilot/balances';

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant();
        $this->inTenant($this->tenant, function (): void {
            foreach (['عليه ألف' => '1000.000', 'عليه تلاتة' => '3000.500', 'ليه عندنا' => '-250.250', 'خالص' => '0.000'] as $name => $balance) {
                $this->party(Customer::class, $name, $balance);
            }
            foreach (['مورد علينا ليه' => '7000.000', 'مورد لينا عليه' => '-400.000', 'مورد تاني لينا عليه' => '-900.000'] as $name => $balance) {
                $this->party(Supplier::class, $name, $balance);
            }
            $this->party(Customer::class, 'محذوف', '99999.000')->delete();
        });
    }

    /** @param class-string<Customer|Supplier> $model */
    private function party(string $model, string $name, string $balance): Customer|Supplier
    {
        $party = $model::query()->create(['name' => $name, 'phone' => '010'.random_int(10000000, 99999999), 'is_active' => true]);
        $party->forceFill(['current_balance' => $balance])->saveQuietly();

        return $party;
    }

    /** @param array<string, string|int> $query */
    private function balances(array $query, ?array $headers = null): TestResponse
    {
        return $this->getJson(self::URL.'?'.http_build_query($query), $headers ?? $this->tenantHeaders($this->tenant));
    }

    /** @return list<array{0: string, 1: string}> */
    private function pairs(TestResponse $response): array
    {
        return array_map(static fn (array $r): array => [$r['name'], $r['amount']], $response->assertOk()->json('data.rows'));
    }

    public function test_customers_who_owe_the_shop_have_a_positive_balance(): void
    {
        $response = $this->balances(['party' => 'customers', 'direction' => 'they_owe_us']);

        $this->assertSame([['عليه تلاتة', '3000.500'], ['عليه ألف', '1000.000']], $this->pairs($response));
        $response->assertJsonPath('data.count', 2)
            ->assertJsonPath('data.total', '4000.500')
            ->assertJsonPath('data.opposite', ['direction' => 'we_owe_them', 'count' => 1, 'total' => '250.250']);
    }

    public function test_customers_the_shop_owes_have_a_negative_balance(): void
    {
        $this->assertSame([['ليه عندنا', '250.250']], $this->pairs($this->balances(['party' => 'customers', 'direction' => 'we_owe_them'])));
    }

    public function test_suppliers_the_shop_owes_have_a_positive_balance(): void
    {
        $this->assertSame([['مورد علينا ليه', '7000.000']], $this->pairs($this->balances(['party' => 'suppliers', 'direction' => 'we_owe_them'])));
    }

    public function test_suppliers_who_owe_the_shop_have_a_negative_balance_biggest_first(): void
    {
        $response = $this->balances(['party' => 'suppliers', 'direction' => 'they_owe_us']);

        $this->assertSame([['مورد تاني لينا عليه', '900.000'], ['مورد لينا عليه', '400.000']], $this->pairs($response));
        $response->assertJsonPath('data.opposite', ['direction' => 'we_owe_them', 'count' => 1, 'total' => '7000.000']);
    }

    public function test_limit_cuts_the_rows_but_not_the_count_and_total(): void
    {
        $response = $this->balances(['party' => 'customers', 'direction' => 'they_owe_us', 'limit' => 1]);

        $this->assertSame([['عليه تلاتة', '3000.500']], $this->pairs($response));
        $response->assertJsonPath('data.count', 2)->assertJsonPath('data.total', '4000.500');
    }

    public function test_no_phone_is_returned(): void
    {
        $body = (string) $this->balances(['party' => 'customers', 'direction' => 'they_owe_us'])->assertOk()->getContent();

        $this->assertStringNotContainsString('phone', $body);
        $this->assertDoesNotMatchRegularExpression('/01\d{9}/', $body);
    }

    public function test_input_is_validated(): void
    {
        $this->balances([])->assertUnprocessable()->assertJsonValidationErrors(['party', 'direction']);
        $this->balances(['party' => 'users', 'direction' => 'they_owe_us'])->assertUnprocessable()->assertJsonValidationErrors('party');
        $this->balances(['party' => 'customers', 'direction' => 'both'])->assertUnprocessable()->assertJsonValidationErrors('direction');
        $this->balances(['party' => 'customers', 'direction' => 'they_owe_us', 'limit' => 51])->assertUnprocessable()->assertJsonValidationErrors('limit');
    }

    public function test_guest_and_users_without_reports_view_are_refused(): void
    {
        $query = ['party' => 'customers', 'direction' => 'they_owe_us'];
        $this->balances($query, $this->tenantGuestHeaders($this->tenant))->assertUnauthorized();
        $this->balances($query, $this->tenantHeaders($this->tenant, $this->createTenantUser($this->tenant, 'cashier')))->assertForbidden();
        $this->balances($query, $this->tenantHeaders($this->tenant, $this->createTenantUser($this->tenant, null, ['reports.view'])))->assertOk();
    }

    public function test_another_tenant_sees_only_its_own_balances(): void
    {
        $query = ['party' => 'customers', 'direction' => 'they_owe_us'];
        $other = $this->createTenant();
        $this->balances($query, $this->tenantHeaders($other))->assertOk()->assertJsonPath('data.count', 0);

        $this->balances($query, [
            'Accept' => 'application/json',
            'X-Tenant' => (string) $this->tenant->getTenantKey(),
            'Authorization' => 'Bearer '.$this->tenantToken($other),
        ])->assertUnauthorized();
    }

    public function test_a_branch_user_sees_only_parties_with_a_document_in_the_users_branches(): void
    {
        $main = (int) $this->tenantStore($this->tenant)->id;
        $this->inTenant($this->tenant, function () use ($main): void {
            $other = (int) Store::query()->create(['name' => 'فرع آخر', 'code' => 'BAL-B', 'type' => 'retail', 'is_main' => false, 'is_active' => true])->id;
            foreach (['عليه ألف' => $main, 'عليه تلاتة' => $other] as $name => $storeId) {
                Invoice::create([
                    'customer_id' => Customer::query()->where('name', $name)->value('id'), 'invoice_number' => 'BAL-'.$storeId, 'store_id' => $storeId,
                    'user_id' => User::query()->value('id') ?? User::factory()->create()->id, 'invoice_date' => now()->toDateString(),
                    'subtotal' => '100.000', 'net_total' => '100.000', 'paid_amount' => '0.000',
                    'remaining_amount' => '100.000', 'status' => 'confirmed', 'payment_type' => 'credit',
                ]);
            }
        });
        $query = ['party' => 'customers', 'direction' => 'they_owe_us'];
        $viewer = $this->createTenantUser($this->tenant, null, ['reports.view']);

        $response = $this->balances($query, $this->tenantHeaders($this->tenant, $viewer));
        $this->assertSame([['عليه ألف', '1000.000']], $this->pairs($response));
        $response->assertJsonPath('data.scope', 'your_branches')->assertJsonPath('data.count', 1)->assertJsonPath('data.total', '1000.000');

        $this->balances($query)->assertOk()->assertJsonPath('data.scope', 'all_branches')->assertJsonPath('data.count', 2);
    }
}
