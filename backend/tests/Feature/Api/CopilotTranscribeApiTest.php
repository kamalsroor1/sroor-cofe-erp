<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\CopilotUsage;
use App\Models\Tenant;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TenantTestCase;

/**
 * ERP Copilot (experimental): POST /api/v1/copilot/transcribe turns a short voice recording into
 * text for the user to review. Same access as asking; the audio is forwarded once, never stored.
 */
final class CopilotTranscribeApiTest extends TenantTestCase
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
        Http::fake([self::URL.'/transcribe' => Http::response(['text' => '  مين أكتر عميل الشهر ده؟ ', 'duration_ms' => 850], $status)]);
    }

    /** A minimal WebM (EBML) header: sniffed as video/webm, like Chrome's MediaRecorder output. */
    private function webm(): UploadedFile
    {
        $bytes = "\x1A\x45\xDF\xA3\x9F\x42\x86\x81\x01\x42\xF7\x81\x01\x42\xF2\x81\x04\x42\xF3\x81\x08\x42\x82\x84webm\x42\x87\x81\x04\x42\x85\x81\x02".str_repeat("\0", 400);

        return UploadedFile::fake()->createWithContent('question.webm', $bytes);
    }

    public function test_recording_is_transcribed_as_audio_webm(): void
    {
        $this->fakeCopilot();
        $file = $this->webm();

        $this->post('/api/v1/copilot/transcribe', ['audio' => $file], $this->tenantHeaders($this->tenant))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.text', 'مين أكتر عميل الشهر ده؟')
            ->assertJsonPath('data.duration_ms', 850);

        Http::assertSent(fn (HttpRequest $r): bool => $r->url() === self::URL.'/transcribe'
            && $r->hasHeader('X-Copilot-Key', self::KEY)
            && $r->hasHeader('X-Tenant', (string) $this->tenant->getTenantKey())
            && ! $r->hasHeader('X-Erp-Token')
            && $r['mime_type'] === 'audio/webm'
            && base64_decode((string) $r['audio'], true) === $file->getContent());
    }

    public function test_voice_has_its_own_monthly_cap(): void
    {
        config(['services.copilot.monthly_questions' => 1]);
        $this->fakeCopilot();
        $headers = $this->tenantHeaders($this->tenant);

        $this->post('/api/v1/copilot/transcribe', ['audio' => $this->webm()], $headers)->assertOk();
        $this->post('/api/v1/copilot/transcribe', ['audio' => $this->webm()], $headers)->assertStatus(429);
    }

    public function test_a_reports_viewer_may_use_voice(): void
    {
        $this->fakeCopilot();
        $viewer = $this->createTenantUser($this->tenant, null, ['reports.view']);

        $this->post('/api/v1/copilot/transcribe', ['audio' => $this->webm()], $this->tenantHeaders($this->tenant, $viewer))->assertOk();
    }

    public function test_user_without_reports_view_is_forbidden(): void
    {
        $this->fakeCopilot();
        $cashier = $this->createTenantUser($this->tenant, 'cashier');

        $this->post('/api/v1/copilot/transcribe', ['audio' => $this->webm()], $this->tenantHeaders($this->tenant, $cashier))->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_guest_is_rejected(): void
    {
        $this->fakeCopilot();

        $this->post('/api/v1/copilot/transcribe', ['audio' => $this->webm()], $this->tenantGuestHeaders($this->tenant))->assertUnauthorized();
        Http::assertNothingSent();
    }

    public function test_only_short_audio_files_are_accepted(): void
    {
        $this->fakeCopilot();
        $headers = $this->tenantHeaders($this->tenant);

        $this->post('/api/v1/copilot/transcribe', [], $headers)->assertUnprocessable()->assertJsonValidationErrors('audio');
        $this->post('/api/v1/copilot/transcribe', ['audio' => UploadedFile::fake()->createWithContent('a.pdf', "%PDF-1.4\n".str_repeat('x', 200))], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('audio');
        $this->post('/api/v1/copilot/transcribe', ['audio' => UploadedFile::fake()->create('long.webm', 3000, 'audio/webm')], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('audio');
        Http::assertNothingSent();
    }

    public function test_failing_service_is_a_translated_503(): void
    {
        $this->fakeCopilot(502);

        $this->post('/api/v1/copilot/transcribe', ['audio' => $this->webm()], $this->tenantHeaders($this->tenant))
            ->assertStatus(503)
            ->assertJsonPath('message', __('copilot.unavailable'));
    }

    public function test_a_busy_service_says_so_and_costs_the_shop_nothing(): void
    {
        Http::fake(['*/transcribe' => Http::response(['error' => 'busy'], 503)]);

        $this->post('/api/v1/copilot/transcribe', ['audio' => $this->webm()], $this->tenantHeaders($this->tenant))
            ->assertStatus(503)->assertJsonPath('message', __('copilot.busy'));
        $this->inTenant($this->tenant, fn () => $this->assertSame(0, CopilotUsage::query()->count()));
    }
}
