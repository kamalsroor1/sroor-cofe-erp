<?php

declare(strict_types=1);

namespace App\Services\Copilot;

use App\Exceptions\CopilotLimitReachedException;
use App\Models\CopilotUsage;
use App\Support\TenantClock;
use Illuminate\Database\Eloquent\Builder;

/**
 * ERP Copilot: records what each question costs and stops a shop at its monthly number of questions
 * (services.copilot.monthly_questions, 0 = no cap). One question is itself capped in tokens by the
 * copilot service, so the number of questions bounds the bill. Voice notes have the same cap of their
 * own. A failed question does not use up the shop's number, but it may have cost tokens, so attempts
 * stop at twice the cap. A row left pending by a killed worker stops counting after a few minutes. Two questions sent at the same moment can pass the cap together; that is accepted.
 */
final class CopilotUsageMeter
{
    private const PENDING_MINUTES = 5;

    public function __construct(private readonly TenantClock $tenantClock) {}

    /** Reserves the row before the call, so questions still running count towards the cap. */
    public function start(string $kind, ?int $userId): CopilotUsage
    {
        $month = $this->tenantClock->businessNow()->format('Y-m');
        $limit = (int) config('services.copilot.monthly_questions', 0);

        if ($limit > 0 && $this->isUsedUp($month, $kind, $limit)) {
            throw CopilotLimitReachedException::monthly($limit);
        }

        return CopilotUsage::query()->create([
            'month' => $month,
            'kind' => $kind,
            'status' => CopilotUsage::STATUS_PENDING,
            'user_id' => $userId,
        ]);
    }

    /** @param array<array-key, mixed> $reply the copilot service's JSON */
    public function done(CopilotUsage $usage, array $reply): void
    {
        $int = static fn (string $key): ?int => is_int($reply[$key] ?? null) ? max(0, $reply[$key]) : null;
        $unverified = $reply['unverified_figures'] ?? [];

        $usage->update([
            'status' => CopilotUsage::STATUS_DONE,
            'model' => is_string($reply['model'] ?? null) ? mb_substr($reply['model'], 0, 100) : null,
            'input_tokens' => $int('input_tokens'),
            'output_tokens' => $int('output_tokens'),
            'duration_ms' => $int('duration_ms'),
            'unverified_figures' => is_array($unverified) ? count($unverified) : 0,
        ]);
    }

    public function failed(CopilotUsage $usage): void
    {
        $usage->update(['status' => CopilotUsage::STATUS_FAILED]);
    }

    /** No answer came. Only a call that never got through (DNS, refused) is sure to have cost nothing. */
    public function lost(CopilotUsage $usage, string $error): void
    {
        preg_match('/cURL error (6|7)\b/', $error) === 1 ? $this->cancel($usage) : $this->failed($usage);
    }

    /** The service answered with an error: 503 (busy) and 403 are refused before the model is asked. */
    public function refused(CopilotUsage $usage, int $status): void
    {
        in_array($status, [403, 503], true) ? $this->cancel($usage) : $this->failed($usage);
    }

    /** The question never reached the model: it cost nothing, so it counts for nothing. */
    private function cancel(CopilotUsage $usage): void
    {
        $usage->delete();
    }

    private function isUsedUp(string $month, string $kind, int $limit): bool
    {
        $attempts = fn (): Builder => CopilotUsage::query()->where('month', $month)->where('kind', $kind);

        $used = $attempts()
            ->where(fn (Builder $query) => $query
                ->where('status', CopilotUsage::STATUS_DONE)
                ->orWhere(fn (Builder $running) => $running
                    ->where('status', CopilotUsage::STATUS_PENDING)
                    ->where('created_at', '>=', now()->subMinutes(self::PENDING_MINUTES))))
            ->count();

        return $used >= $limit || $attempts()->count() >= $limit * 2;
    }
}
