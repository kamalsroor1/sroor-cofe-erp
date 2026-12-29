<?php

declare(strict_types=1);

namespace App\Actions\Copilot;

use App\DTOs\Copilot\TranscribeCopilotDTO;
use App\Exceptions\CopilotUnavailableException;
use App\Models\CopilotUsage;
use App\Services\Copilot\CopilotUsageMeter;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * ERP Copilot (experimental, local): voice question → text. The copilot service sends the audio
 * to the speech model once; nothing is stored. The text goes back to the user to review and send.
 */
final class TranscribeCopilotAction
{
    public function __construct(private readonly CopilotUsageMeter $meter) {}

    /**
     * @return array{text: string, duration_ms: int|null}
     */
    public function execute(TranscribeCopilotDTO $dto): array
    {
        $url = (string) config('services.copilot.url');
        $key = (string) config('services.copilot.key');
        if ($url === '' || $key === '') {
            throw CopilotUnavailableException::unavailable();
        }

        $usage = $this->meter->start(CopilotUsage::KIND_TRANSCRIBE, $dto->userId);

        try {
            $response = Http::timeout((int) config('services.copilot.timeout', 60))
                ->acceptJson()
                ->withHeaders(['X-Copilot-Key' => $key, 'X-Tenant' => $dto->tenantId])
                ->post(rtrim($url, '/').'/transcribe', [
                    'audio' => base64_encode($dto->audio),
                    'mime_type' => $dto->mimeType,
                ]);
        } catch (ConnectionException $e) {
            $this->meter->lost($usage, $e->getMessage());
            Log::warning('copilot: transcribe unreachable', ['error' => $e->getMessage()]);
            throw CopilotUnavailableException::unavailable();
        }

        $text = $response->json('text');
        if (! $response->successful() || ! is_string($text)) {
            $this->meter->refused($usage, $response->status());
            Log::warning('copilot: transcribe bad response', ['status' => $response->status()]);
            throw CopilotUnavailableException::fromError($response->json('error'));
        }

        $this->meter->done($usage, (array) $response->json());
        $duration = $response->json('duration_ms');

        return [
            'text' => mb_substr(trim($text), 0, 500),
            'duration_ms' => is_int($duration) ? $duration : null,
        ];
    }
}
