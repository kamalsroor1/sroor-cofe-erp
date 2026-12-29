<?php

declare(strict_types=1);

namespace App\DTOs\Copilot;

/** The morning brief of one branch (null = every branch), as of a business date. */
final readonly class DailyBriefQueryDTO
{
    public function __construct(
        public string $today,
        public ?int $storeId,
        public bool $canSeeStock,
    ) {}

    /** @param array{today: string, store_id: int|null, can_see_stock: bool} $data */
    public static function fromArray(array $data): self
    {
        return new self($data['today'], $data['store_id'], $data['can_see_stock']);
    }

    /** @return array{today: string, store_id: int|null, can_see_stock: bool} */
    public function toArray(): array
    {
        return ['today' => $this->today, 'store_id' => $this->storeId, 'can_see_stock' => $this->canSeeStock];
    }
}
