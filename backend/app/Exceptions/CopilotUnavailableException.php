<?php

declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

/** ERP Copilot (experimental): the copilot service is not configured or did not answer. */
final class CopilotUnavailableException extends BusinessRuleException
{
    public static function unavailable(): static
    {
        return new self('copilot.unavailable', [], Response::HTTP_SERVICE_UNAVAILABLE);
    }
}
