<?php

declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

/** ERP Copilot: the shop used all its questions of the month. */
final class CopilotLimitReachedException extends BusinessRuleException
{
    public static function monthly(int $limit): static
    {
        return new self('copilot.monthly_limit', ['limit' => $limit], Response::HTTP_TOO_MANY_REQUESTS);
    }
}
