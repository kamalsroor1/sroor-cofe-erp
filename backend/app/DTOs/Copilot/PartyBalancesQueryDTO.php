<?php

declare(strict_types=1);

namespace App\DTOs\Copilot;

/** ERP Copilot: one validated "who owes whom" query. */
final readonly class PartyBalancesQueryDTO
{
    public const PARTIES = ['customers', 'suppliers'];

    /** `they_owe_us` = لينا عندهم, `we_owe_them` = علينا ليهم. */
    public const DIRECTIONS = ['they_owe_us', 'we_owe_them'];

    public const DEFAULT_LIMIT = 10;

    public const MAX_LIMIT = 50;

    /** @param list<int>|null $storeIds the only branches the caller may see; null = all */
    public function __construct(
        public string $party,
        public string $direction,
        public int $limit = self::DEFAULT_LIMIT,
        public ?array $storeIds = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>|null  $storeIds
     */
    public static function fromArray(array $data, ?array $storeIds = null): self
    {
        return new self(
            party: (string) $data['party'],
            direction: (string) $data['direction'],
            limit: (int) ($data['limit'] ?? self::DEFAULT_LIMIT),
            storeIds: $storeIds,
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['party' => $this->party, 'direction' => $this->direction, 'limit' => $this->limit, 'store_ids' => $this->storeIds];
    }
}
