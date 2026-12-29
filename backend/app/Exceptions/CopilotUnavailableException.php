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

    /** What to tell the user when the service answered with an error. */
    public static function fromError(mixed $error): static
    {
        return match ($error) {
            'busy' => self::busy(),
            'provider_limit' => new self('copilot.provider_limit', [], Response::HTTP_SERVICE_UNAVAILABLE),
            default => self::unavailable(),
        };
    }

    /** Too many questions at once, for this shop or for all. */
    public static function busy(): static
    {
        return new self('copilot.busy', [], Response::HTTP_SERVICE_UNAVAILABLE);
    }
}
