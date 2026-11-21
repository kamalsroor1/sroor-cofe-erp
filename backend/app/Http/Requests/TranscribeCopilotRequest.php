<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** ERP Copilot (experimental): a short voice question to turn into text. Same access as asking. */
final class TranscribeCopilotRequest extends FormRequest
{
    /** Browsers record WebM/Ogg/MP4; file sniffing can report the WebM/MP4 container as video. */
    public const MIME_TYPES = [
        'audio/webm', 'video/webm', 'audio/ogg', 'application/ogg', 'audio/mp4', 'video/mp4',
        'audio/mpeg', 'audio/wav', 'audio/x-wav', 'audio/aac', 'audio/flac', 'audio/x-flac',
    ];

    /** About 60 seconds of speech fits easily. */
    public const MAX_KILOBYTES = 2048;

    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->hasRole('admin') || $user->can('reports.view'));
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'audio' => ['required', 'file', 'max:'.self::MAX_KILOBYTES, 'mimetypes:'.implode(',', self::MIME_TYPES)],
        ];
    }
}
