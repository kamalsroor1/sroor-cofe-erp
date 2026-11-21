<?php

declare(strict_types=1);

namespace App\DTOs\Copilot;

use App\DTOs\Reports\ReportFilterDTO;

/** ERP Copilot analytics layer (experimental): one validated sales analytics query. */
final readonly class SalesAnalyticsQueryDTO
{
    /**
     * @param  list<string>  $metrics
     * @param  list<string>  $groupBy
     */
    public function __construct(
        public ReportFilterDTO $period,
        public array $metrics,
        public array $groupBy,
        public string $orderBy,
        public string $direction,
        public int $limit,
        public ?int $customerId,
        public ?int $itemId,
        public ?int $categoryId,
        public ?int $cashierId,
        public ?string $paymentMethod,
        public ?int $topPerGroup = null,
    ) {}

    /** Comma list or array → unique, trimmed, non-empty values. */
    private static function list(mixed $value): array
    {
        $items = is_array($value) ? $value : explode(',', (string) $value);

        return array_values(array_unique(array_filter(array_map(static fn ($v): string => trim((string) $v), $items), static fn (string $v): bool => $v !== '')));
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data, ReportFilterDTO $period): self
    {
        $metrics = self::list($data['metrics'] ?? 'quantity');
        $orderBy = isset($data['order_by']) && $data['order_by'] !== '' ? (string) $data['order_by'] : $metrics[0];
        $int = static fn (string $key): ?int => isset($data[$key]) && $data[$key] !== '' ? (int) $data[$key] : null;

        return new self(
            period: $period,
            metrics: $metrics,
            groupBy: self::list($data['group_by'] ?? ''),
            orderBy: $orderBy,
            direction: ($data['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc',
            limit: isset($data['limit']) ? (int) $data['limit'] : 10,
            customerId: $int('customer_id'),
            itemId: $int('item_id'),
            categoryId: $int('category_id'),
            cashierId: $int('cashier_id'),
            paymentMethod: isset($data['payment_method']) && $data['payment_method'] !== '' ? (string) $data['payment_method'] : null,
            topPerGroup: $int('top_per_group'),
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'from' => $this->period->from_date,
            'to' => $this->period->to_date,
            'store_id' => $this->period->store_id,
            'metrics' => $this->metrics,
            'group_by' => $this->groupBy,
            'order_by' => $this->orderBy,
            'direction' => $this->direction,
            'limit' => $this->limit,
            'top_per_group' => $this->topPerGroup,
        ];
    }
}
