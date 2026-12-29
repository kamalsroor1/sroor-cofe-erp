<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\Tenant;
use App\Services\Help\HelpArticles;
use Tests\TenantTestCase;

/** GET /api/v1/copilot/help: the help articles as steps the assistant can quote. */
final class CopilotHelpApiTest extends TenantTestCase
{
    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant();
    }

    public function test_any_signed_in_user_finds_the_steps_and_the_screen(): void
    {
        $headers = $this->tenantHeaders($this->tenant, $this->createTenantUser($this->tenant));

        $this->getJson('/api/v1/copilot/help?q='.urlencode('إزاي أعمل مرتجع؟'), $headers)
            ->assertOk()
            ->assertJsonPath('data.sections.0.screen.route', 'returns.create')
            ->assertJsonCount(3, 'data.sections');
        $this->getJson('/api/v1/copilot/help?locale=en&q=close+shift', $headers)
            ->assertOk()->assertJsonPath('data.sections.0.screen.route', 'daily_journal.index');
        // The model may translate the task: the answer still comes in the language asked for.
        $this->getJson('/api/v1/copilot/help?locale=en&q='.urlencode('إغلاق الوردية'), $headers)
            ->assertOk()->assertJsonPath('data.sections.0.heading', 'Close a shift and the Z report');
        $this->getJson('/api/v1/copilot/help?q=zzzz', $headers)->assertOk()->assertJsonPath('data.sections', []);
    }

    public function test_it_is_validated_and_needs_a_login(): void
    {
        $headers = $this->tenantHeaders($this->tenant);
        $this->getJson('/api/v1/copilot/help', $headers)->assertUnprocessable()->assertJsonValidationErrors('q');
        $this->getJson('/api/v1/copilot/help?q=x&locale=../..', $headers)->assertUnprocessable()->assertJsonValidationErrors('locale');
        $this->getJson('/api/v1/copilot/help?q=x', $this->tenantGuestHeaders($this->tenant))->assertUnauthorized();
    }

    public function test_both_languages_cover_the_same_topics_and_every_screen_exists(): void
    {
        $help = new HelpArticles;
        $routes = array_map(static fn (array $s): ?string => $s['screen']['route'] ?? null, $help->sections('ar'));
        $this->assertGreaterThan(35, count($routes));
        $this->assertSame($routes, array_map(static fn (array $s): ?string => $s['screen']['route'] ?? null, $help->sections('en')));

        $router = (string) file_get_contents(resource_path('js/router/index.js'));
        foreach (array_unique(array_filter($routes)) as $route) {
            $this->assertStringContainsString("name: '{$route}'", $router);
        }
        foreach (['ar', 'en'] as $locale) {
            foreach ($help->sections($locale) as $section) {
                $this->assertStringNotContainsString('@screen', $section['text'], $section['heading']);
                $this->assertNotSame('', $section['text']);
            }
        }
    }

    /** A renamed button must break here, not in front of a user following the steps. */
    public function test_every_label_in_bold_is_a_real_label_of_the_system(): void
    {
        foreach (['ar', 'en'] as $locale) {
            $labels = '';
            foreach (glob(lang_path($locale.'/*.php')) ?: [] as $file) {
                $labels .= json_encode(require $file, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            foreach ((new HelpArticles)->sections($locale) as $section) {
                preg_match_all('/\*\*(.+?)\*\*/', $section['text'], $bold);
                foreach (array_filter([...$bold[1], $section['screen']['label'] ?? null]) as $label) {
                    if (preg_match('/^F\d+$/', $label) !== 1) {
                        $this->assertStringContainsString($label, $labels, "{$locale}: {$section['heading']}");
                    }
                }
            }
        }
    }
}
