<?php

declare(strict_types=1);

namespace App\DTOs\Copilot;

/** One voice recording to transcribe; the audio is forwarded once and never stored. */
final readonly class TranscribeCopilotDTO
{
    /** Sniffed container types mapped to the audio type the speech model expects. */
    private const AUDIO_TYPES = [
        'video/webm' => 'audio/webm',
        'video/mp4' => 'audio/mp4',
        'application/ogg' => 'audio/ogg',
        'audio/x-wav' => 'audio/wav',
        'audio/x-flac' => 'audio/flac',
    ];

    public function __construct(
        public string $audio,
        public string $mimeType,
        public string $tenantId,
        public ?int $userId = null,
    ) {}

    public static function fromUpload(string $contents, string $sniffedMimeType, string $tenantId, ?int $userId = null): self
    {
        $type = strtolower(trim(explode(';', $sniffedMimeType)[0]));

        return new self(audio: $contents, mimeType: self::AUDIO_TYPES[$type] ?? $type, tenantId: $tenantId, userId: $userId);
    }
}
