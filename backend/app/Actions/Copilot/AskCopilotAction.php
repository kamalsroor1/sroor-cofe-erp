<?php

declare(strict_types=1);

namespace App\Actions\Copilot;

use App\DTOs\Copilot\AskCopilotDTO;
use App\Exceptions\CopilotUnavailableException;
use App\Models\CopilotUsage;
use App\Services\Copilot\CopilotUsageMeter;
use App\Services\Settings\TenantSettings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * ERP Copilot (experimental, local): forwards a question to the copilot service (erp-copilot repo,
 * internal HTTP API). The service answers by calling this ERP's read endpoints with the caller's
 * own token, tenant and store, so ERP permissions and tenant/store isolation still apply.
 */
final class AskCopilotAction
{
    public function __construct(
        private readonly CopilotUsageMeter $meter,
        private readonly TenantSettings $settings,
    ) {}

    /**
     * @return array{answer: string, tool_calls: list<array{name: string}>, suggestions: list<string>, duration_ms: int|null, model: string|null}
     */
    public function execute(AskCopilotDTO $dto): array
    {
        $url = (string) config('services.copilot.url');
        $key = (string) config('services.copilot.key');
        if ($url === '' || $key === '') {
            throw CopilotUnavailableException::unavailable();
        }

        $headers = [
            'X-Copilot-Key' => $key,
            'X-Erp-Token' => $dto->erpToken,
            'X-Tenant' => $dto->tenantId,
            'X-Shop-Timezone' => $this->settings->timezone(),
            // Headers are Latin-1: the label may be Arabic.
            'X-Shop-Currency' => rawurlencode($this->settings->currencyLabel()),
            'X-Hide-Names' => config('services.copilot.hide_names', true) ? '1' : '0',
        ];
        if ($dto->storeId !== null) {
            $headers['X-Store-Id'] = $dto->storeId;
        }

        $usage = $this->meter->start(CopilotUsage::KIND_ASK, $dto->userId);

        try {
            $response = Http::timeout((int) config('services.copilot.timeout', 60))
                ->acceptJson()
                ->withHeaders($headers)
                ->post(rtrim($url, '/').'/ask', ['question' => $dto->question]);
        } catch (ConnectionException $e) {
            $this->meter->failed($usage);
            Log::warning('copilot: service unreachable', ['error' => $e->getMessage()]);
            throw CopilotUnavailableException::unavailable();
        }

        $answer = $response->json('answer');
        if (! $response->successful() || ! is_string($answer)) {
            $this->meter->failed($usage);
            Log::warning('copilot: bad response', ['status' => $response->status()]);
            throw CopilotUnavailableException::unavailable();
        }

        $this->meter->done($usage, (array) $response->json());

        $toolCalls = [];
        foreach ((array) $response->json('tool_calls', []) as $call) {
            if (is_array($call) && is_string($call['name'] ?? null)) {
                $toolCalls[] = ['name' => $call['name']];
            }
        }

        // Follow-up questions suggested by the copilot: at most 3 short plain strings.
        $suggestions = [];
        foreach ((array) $response->json('suggestions', []) as $suggestion) {
            if (is_string($suggestion) && trim($suggestion) !== '' && mb_strlen($suggestion) <= 120 && count($suggestions) < 3) {
                $suggestions[] = trim($suggestion);
            }
        }

        $duration = $response->json('duration_ms');
        $model = $response->json('model');

        return [
            'answer' => $answer,
            'tool_calls' => $toolCalls,
            'suggestions' => $suggestions,
            'duration_ms' => is_int($duration) ? $duration : null,
            'model' => is_string($model) ? $model : null,
        ];
    }
}
