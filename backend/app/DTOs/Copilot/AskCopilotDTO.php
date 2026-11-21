<?php

declare(strict_types=1);

namespace App\DTOs\Copilot;

/**
 * One copilot question in the caller's own ERP context: the copilot calls the ERP API back with
 * the caller's token, so it can never read more than the caller is allowed to.
 */
final readonly class AskCopilotDTO
{
    public function __construct(
        public string $question,
        public string $erpToken,
        public string $tenantId,
        public ?string $storeId,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $storeId = isset($data['store_id']) && $data['store_id'] !== '' ? (string) $data['store_id'] : null;

        return new self(
            question: trim((string) $data['question']),
            erpToken: (string) $data['erp_token'],
            tenantId: (string) $data['tenant_id'],
            storeId: $storeId,
        );
    }

    /** @return array<string, string|null> */
    public function toArray(): array
    {
        return [
            'question' => $this->question,
            'tenant_id' => $this->tenantId,
            'store_id' => $this->storeId,
        ];
    }
}
