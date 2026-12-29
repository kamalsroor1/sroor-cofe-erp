<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * ERP Copilot (tenant DB): the cost of one question or voice note, never its text.
 *
 * @property int $id
 * @property string $month
 * @property string $kind
 * @property string $status
 * @property int|null $user_id
 * @property string|null $model
 * @property int|null $input_tokens
 * @property int|null $output_tokens
 * @property int|null $duration_ms
 * @property int $unverified_figures
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class CopilotUsage extends Model
{
    public const KIND_ASK = 'ask';

    public const KIND_TRANSCRIBE = 'transcribe';

    public const STATUS_PENDING = 'pending';

    public const STATUS_DONE = 'done';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'month',
        'kind',
        'status',
        'user_id',
        'model',
        'input_tokens',
        'output_tokens',
        'duration_ms',
        'unverified_figures',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'duration_ms' => 'integer',
            'unverified_figures' => 'integer',
        ];
    }
}
