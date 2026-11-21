<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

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
            && $r['question'] === 'المبيعات الشهر ده؟');
    }

    public function test_a_reports_viewer_may_ask(): void
    {
        $this->fakeCopilot();
        $viewer = $this->createTenantUser($this->tenant, null, ['reports.view']);

        $this->postJson('/api/v1/copilot/ask', ['question' => 'كام فاتورة؟'], $this->tenantHeaders($this->tenant, $viewer))
            ->assertOk();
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
