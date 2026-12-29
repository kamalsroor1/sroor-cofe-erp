<?php

declare(strict_types=1);

namespace App\DTOs\Copilot;

/**
 * One copilot question in the caller's own ERP context: the copilot calls the ERP API back with
 * the caller's token, so it can never read more than the caller is allowed to.
 */
final readonly class AskCopilotDTO
{
    /**
     * @param  list<array{question: string, answer: string, names: array<string, string>}>  $history  earlier turns, oldest first
     * @param  array{name: string, record?: array{type: string, id: int}}|null  $screen  the page the user has open
     * @param  list<string>  $drafts  the forms this user may have filled in
     */
    public function __construct(
        public string $question,
        public string $erpToken,
        public string $tenantId,
        public ?string $storeId,
        public ?int $userId = null,
        public array $history = [],
        public ?array $screen = null,
        public array $drafts = [],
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
            userId: isset($data['user_id']) ? (int) $data['user_id'] : null,
            history: array_values(array_map(static fn (array $turn): array => [
                'question' => (string) $turn['question'],
                'answer' => (string) $turn['answer'],
                'names' => (array) ($turn['names'] ?? []),
            ], (array) ($data['history'] ?? []))),
            screen: self::screen($data['screen'] ?? null),
            drafts: array_values((array) ($data['drafts'] ?? [])),
        );
    }

    /** @return array{name: string, record?: array{type: string, id: int}}|null */
    private static function screen(mixed $screen): ?array
    {
        if (! is_array($screen) || ! isset($screen['name'])) {
            return null;
        }
        $record = $screen['record'] ?? null;

        return [
            'name' => (string) $screen['name'],
            ...(is_array($record) ? ['record' => ['type' => (string) $record['type'], 'id' => (int) $record['id']]] : []),
        ];
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'question' => $this->question,
            'tenant_id' => $this->tenantId,
            'store_id' => $this->storeId,
            'user_id' => $this->userId,
            'history' => $this->history,
            'screen' => $this->screen,
            'drafts' => $this->drafts,
        ];
    }
}
