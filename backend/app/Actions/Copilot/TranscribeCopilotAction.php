<?php

declare(strict_types=1);

namespace App\Actions\Copilot;

use App\DTOs\Copilot\TranscribeCopilotDTO;
use App\Exceptions\CopilotUnavailableException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * ERP Copilot (experimental, local): voice question → text. The copilot service sends the audio
 * to the speech model once; nothing is stored. The text goes back to the user to review and send.
 */
final class TranscribeCopilotAction
{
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

        try {
            $response = Http::timeout((int) config('services.copilot.timeout', 60))
                ->acceptJson()
                ->withHeaders(['X-Copilot-Key' => $key])
                ->post(rtrim($url, '/').'/transcribe', [
                    'audio' => base64_encode($dto->audio),
                    'mime_type' => $dto->mimeType,
                ]);
        } catch (ConnectionException $e) {
            Log::warning('copilot: transcribe unreachable', ['error' => $e->getMessage()]);
            throw CopilotUnavailableException::unavailable();
        }

        $text = $response->json('text');
        if (! $response->successful() || ! is_string($text)) {
            Log::warning('copilot: transcribe bad response', ['status' => $response->status()]);
            throw CopilotUnavailableException::unavailable();
        }

        $duration = $response->json('duration_ms');

        return [
            'text' => mb_substr(trim($text), 0, 500),
            'duration_ms' => is_int($duration) ? $duration : null,
        ];
    }
}
