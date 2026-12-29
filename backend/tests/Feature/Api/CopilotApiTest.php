<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\CopilotUsage;
use App\Models\Tenant;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TenantTestCase;

/**
 * ERP Copilot (experimental): POST /api/v1/copilot/ask forwards the question to the copilot service
 * with the caller's own token, tenant and store, so the copilot reads only what the caller may read.
 */
final class CopilotApiTest extends TenantTestCase
{
    private const URL = 'http://copilot.test';

    private const KEY = 'test-shared-key-0123456789abcdef';

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.copilot.url' => self::URL, 'services.copilot.key' => self::KEY, 'services.copilot.timeout' => 5]);
        $this->tenant = $this->createTenant();
    }

    private function fakeCopilot(int $status = 200): void
    {
        Http::fake([self::URL.'/ask' => Http::response([
            'answer' => 'صافي المبيعات 1,500 جنيه.',
            'tool_calls' => [['name' => 'get_sales_summary', 'input' => ['period' => 'this_month']]],
            'suggestions' => ['وفي الشهر اللي فات؟', ['not' => 'a string'], str_repeat('x', 121), 'مين أكتر عميل؟', 'المبيعات حسب القسم؟', 'رابع'],
            'steps' => 2,
            'duration_ms' => 1200,
            'input_tokens' => 5200,
            'output_tokens' => 140,
            'unverified_figures' => ['9,999'],
            'model' => 'google/test',
        ], $status)]);
    }

    public function test_admin_gets_an_answer_and_the_callers_own_context_is_forwarded(): void
    {
        $this->fakeCopilot();
        $headers = $this->tenantHeaders($this->tenant);
        $token = Str::after($headers['Authorization'], 'Bearer ');

        $this->postJson('/api/v1/copilot/ask', ['question' => '  المبيعات الشهر ده؟ '], $headers)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.answer', 'صافي المبيعات 1,500 جنيه.')
            ->assertJsonPath('data.tool_calls', [['name' => 'get_sales_summary']])
            ->assertJsonPath('data.suggestions', ['وفي الشهر اللي فات؟', 'مين أكتر عميل؟', 'المبيعات حسب القسم؟'])
            ->assertJsonPath('data.duration_ms', 1200)
            ->assertJsonPath('data.model', 'google/test');

        Http::assertSent(fn (HttpRequest $r): bool => $r->url() === self::URL.'/ask'
            && $r->hasHeader('X-Copilot-Key', self::KEY)
            && $r->hasHeader('X-Erp-Token', $token)
            && $r->hasHeader('X-Tenant', (string) $this->tenant->getTenantKey())
            && $r->hasHeader('X-Store-Id', $headers['X-Store-Id'])
            && $r->hasHeader('X-Shop-Timezone', 'Africa/Cairo')
            && $r->hasHeader('X-Shop-Currency')
            && $r->hasHeader('X-Hide-Names', '1')
            && $r['question'] === 'المبيعات الشهر ده؟');
    }

    public function test_a_reports_viewer_may_ask(): void
    {
        $this->fakeCopilot();
        $viewer = $this->createTenantUser($this->tenant, null, ['reports.view']);

        $this->postJson('/api/v1/copilot/ask', ['question' => 'كام فاتورة؟'], $this->tenantHeaders($this->tenant, $viewer))
            ->assertOk();
    }

    public function test_usage_is_recorded_without_the_question(): void
    {
        $this->fakeCopilot();
        $this->postJson('/api/v1/copilot/ask', ['question' => 'سؤال سري'], $this->tenantHeaders($this->tenant))->assertOk();

        $rows = $this->inTenant($this->tenant, fn (): array => CopilotUsage::query()->get()->toArray());
        $this->assertCount(1, $rows);
        $this->assertSame(['ask', 'done', 5200, 140, 1, 'google/test'], [
            $rows[0]['kind'], $rows[0]['status'], $rows[0]['input_tokens'], $rows[0]['output_tokens'], $rows[0]['unverified_figures'], $rows[0]['model'],
        ]);
        $this->assertNotNull($rows[0]['user_id']);
        $this->assertStringNotContainsString('سري', (string) json_encode($rows, JSON_UNESCAPED_UNICODE));
    }

    public function test_monthly_cap_stops_the_shop_until_next_month_and_only_that_shop(): void
    {
        config(['services.copilot.monthly_questions' => 2]);
        $this->travelTo('2026-12-15 12:00:00');
        $this->fakeCopilot();
        $ask = fn (Tenant $tenant) => $this->postJson('/api/v1/copilot/ask', ['question' => 'x'], $this->tenantHeaders($tenant));

        $ask($this->tenant)->assertOk();
        $ask($this->tenant)->assertOk();
        $ask($this->tenant)->assertStatus(429)->assertJsonPath('message', __('copilot.monthly_limit', ['limit' => 2]));
        Http::assertSentCount(2);

        $ask($this->createTenant())->assertOk();

        $this->travelTo('2027-01-01 12:00:00');
        $ask($this->tenant)->assertOk();
    }

    public function test_a_failed_question_does_not_count(): void
    {
        config(['services.copilot.monthly_questions' => 1]);
        Http::fakeSequence()->push([], 502)->push(['answer' => 'تمام']);
        $headers = $this->tenantHeaders($this->tenant);

        $this->postJson('/api/v1/copilot/ask', ['question' => 'x'], $headers)->assertStatus(503);
        $this->postJson('/api/v1/copilot/ask', ['question' => 'x'], $headers)->assertOk();
    }

    public function test_failures_cannot_go_on_for_ever_and_a_dead_question_frees_its_place(): void
    {
        config(['services.copilot.monthly_questions' => 1]);
        $this->travelTo('2026-12-15 12:00:00');
        $this->fakeCopilot(502);
        $headers = $this->tenantHeaders($this->tenant);
        $ask = fn () => $this->postJson('/api/v1/copilot/ask', ['question' => 'x'], $headers);

        $this->inTenant($this->tenant, fn () => CopilotUsage::query()->create(['month' => '2026-12', 'kind' => 'ask', 'status' => 'pending']));
        $ask()->assertStatus(429);

        $this->travelTo('2026-12-15 12:06:00');
        $ask()->assertStatus(503);
        $ask()->assertStatus(429);
        Http::assertSentCount(1);
    }

    public function test_question_is_validated(): void
    {
        $this->fakeCopilot();
        $headers = $this->tenantHeaders($this->tenant);

        $this->postJson('/api/v1/copilot/ask', ['question' => ''], $headers)->assertUnprocessable()->assertJsonValidationErrors('question');
        $this->postJson('/api/v1/copilot/ask', ['question' => str_repeat('x', 501)], $headers)->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_guest_is_rejected(): void
    {
        $this->fakeCopilot();

        $this->postJson('/api/v1/copilot/ask', ['question' => 'x'], $this->tenantGuestHeaders($this->tenant))->assertUnauthorized();
        Http::assertNothingSent();
    }

    public function test_user_without_reports_view_is_forbidden(): void
    {
        $this->fakeCopilot();
        $cashier = $this->createTenantUser($this->tenant, 'cashier');

        $this->postJson('/api/v1/copilot/ask', ['question' => 'المبيعات؟'], $this->tenantHeaders($this->tenant, $cashier))->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_token_of_another_tenant_cannot_ask(): void
    {
        $this->fakeCopilot();
        $other = $this->createTenant();
        $foreignToken = $this->tenantToken($other);

        $this->postJson('/api/v1/copilot/ask', ['question' => 'x'], [
            'Accept' => 'application/json',
            'X-Tenant' => (string) $this->tenant->getTenantKey(),
            'Authorization' => 'Bearer '.$foreignToken,
            'X-Store-Id' => (string) $this->tenantStore($this->tenant)->id,
        ])->assertUnauthorized();
        Http::assertNothingSent();
    }

    public function test_unconfigured_service_is_a_translated_503(): void
    {
        config(['services.copilot.url' => null]);
        Http::fake();

        $this->postJson('/api/v1/copilot/ask', ['question' => 'x'], $this->tenantHeaders($this->tenant))
            ->assertStatus(503)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', __('copilot.unavailable'));
        Http::assertNothingSent();
    }

    public function test_failing_service_is_a_503_without_internals(): void
    {
        $this->fakeCopilot(502);

        $response = $this->postJson('/api/v1/copilot/ask', ['question' => 'x'], $this->tenantHeaders($this->tenant))
            ->assertStatus(503)
            ->assertJsonPath('message', __('copilot.unavailable'));
        $this->assertStringNotContainsString('google/test', (string) $response->getContent());
    }
}
