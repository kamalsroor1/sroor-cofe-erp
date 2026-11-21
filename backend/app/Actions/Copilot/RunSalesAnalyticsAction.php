<?php

declare(strict_types=1);

namespace App\Actions\Copilot;

use App\DTOs\Copilot\SalesAnalyticsQueryDTO;
use App\Services\Reports\InvoiceAggregates;
use App\Support\Copilot\SalesAnalyticsFields;
use App\Support\Money\Decimal;
use Illuminate\Support\Facades\DB;

/**
 * ERP Copilot analytics layer (experimental): runs one aggregate query over gross sales lines of
 * confirmed, non-deleted invoices in the period and store scope (InvoiceAggregates::confirmed,
 * the reports' own base). Only SalesAnalyticsFields expressions reach SQL; filters are bindings.
 */
final class RunSalesAnalyticsAction
{
    private const WEEKDAYS = [1 => 'Sunday', 2 => 'Monday', 3 => 'Tuesday', 4 => 'Wednesday', 5 => 'Thursday', 6 => 'Friday', 7 => 'Saturday'];

    public function __construct(
        private readonly InvoiceAggregates $invoices,
    ) {}

    /** @return array<string, mixed> */
    public function execute(SalesAnalyticsQueryDTO $dto): array
    {
        $driver = DB::connection()->getDriverName();
        $period = $dto->period;

        $query = $this->invoices->confirmed($period->from_date, $period->to_date, $period->store_id)
            ->join('invoice_items', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->whereNull('invoice_items.deleted_at');

        if (in_array('category', $dto->groupBy, true) || $dto->categoryId !== null) {
            $query->leftJoin('items', 'items.id', '=', 'invoice_items.item_id');
        }

        $query
            ->when($dto->customerId !== null, fn ($q) => $q->where('invoices.customer_id', $dto->customerId))
            ->when($dto->itemId !== null, fn ($q) => $q->where('invoice_items.item_id', $dto->itemId))
            ->when($dto->categoryId !== null, fn ($q) => $q->where('items.category_id', $dto->categoryId))
            ->when($dto->cashierId !== null, fn ($q) => $q->where('invoices.user_id', $dto->cashierId))
            ->when($dto->paymentMethod !== null, fn ($q) => $q->where('invoices.payment_method', $dto->paymentMethod));

        foreach ($dto->groupBy as $index => $dimension) {
            $expression = SalesAnalyticsFields::keyExpression($dimension, $driver);
            $query->selectRaw("{$expression} as g{$index}")->groupByRaw($expression);
        }
        foreach ($dto->metrics as $metric) {
            $query->selectRaw(SalesAnalyticsFields::METRICS[$metric]." as m_{$metric}");
        }

        $orderExpression = SalesAnalyticsFields::METRICS[$dto->orderBy].' '.$dto->direction;
        $maxRows = $dto->limit;

        if ($dto->topPerGroup !== null) {
            // Top N of the second dimension inside every value of the first (e.g. best item of each
            // month): rank inside each partition with a window function, then keep rank <= N.
            $first = SalesAnalyticsFields::keyExpression($dto->groupBy[0], $driver);
            $second = SalesAnalyticsFields::keyExpression($dto->groupBy[1], $driver);
            $query->selectRaw("ROW_NUMBER() OVER (PARTITION BY {$first} ORDER BY {$orderExpression}, {$second}) as rn");
            $maxRows = SalesAnalyticsFields::MAX_PER_GROUP_ROWS;
            $query = DB::query()->fromSub($query, 'ranked')
                ->where('rn', '<=', $dto->topPerGroup)
                ->orderBy('g0')
                ->orderBy('rn')
                ->limit($maxRows + 1);
        } elseif ($dto->groupBy !== []) {
            $query->orderByRaw($orderExpression)->limit($maxRows + 1);
        }

        $rows = $query->get()->all();
        $truncated = count($rows) > $maxRows;
        $rows = array_slice($rows, 0, $maxRows);
        $labels = $this->labels($dto->groupBy, $rows);

        return [
            // Line totals: equal to the item reports' gross figures; before invoice-level discounts
            // (which the summary report deducts) and before sales returns.
            'basis' => 'sales_lines_before_invoice_discounts_and_returns',
            'period' => ['from' => $period->from_date, 'to' => $period->to_date],
            'store_id' => $period->store_id,
            'group_by' => $dto->groupBy,
            'metrics' => $dto->metrics,
            'order_by' => $dto->orderBy,
            'direction' => $dto->direction,
            'top_per_group' => $dto->topPerGroup,
            'truncated' => $truncated,
            'rows' => array_map(fn (object $row): array => $this->row($row, $dto, $labels), $rows),
        ];
    }

    /**
     * Names of the entity dimensions present in the rows (deleted records keep their name).
     *
     * @param  list<string>  $groupBy
     * @param  list<object>  $rows
     * @return array<int, array<int|string, string>>
     */
    private function labels(array $groupBy, array $rows): array
    {
        $labels = [];
        foreach ($groupBy as $index => $dimension) {
            if (! in_array($dimension, SalesAnalyticsFields::ENTITY_DIMENSIONS, true)) {
                continue;
            }
            $ids = array_values(array_filter(array_map(static fn (object $row) => $row->{"g{$index}"}, $rows), static fn ($id) => $id !== null));
            [$table, $column] = SalesAnalyticsFields::labelSource($dimension);
            /** @var array<int|string, string> $names */
            $names = $ids === [] ? [] : DB::table($table)->whereIn('id', $ids)->pluck($column, 'id')->all();
            $labels[$index] = $names;
        }

        return $labels;
    }

    /**
     * @param  array<int, array<int|string, string>>  $labels
     * @return array<string, mixed>
     */
    private function row(object $row, SalesAnalyticsQueryDTO $dto, array $labels): array
    {
        $out = [];
        foreach ($dto->groupBy as $index => $dimension) {
            $value = $row->{"g{$index}"};
            if (isset($labels[$index])) {
                $out[$dimension] = ['id' => $value === null ? null : (int) $value, 'name' => $value === null ? null : ($labels[$index][$value] ?? null)];
            } elseif ($dimension === 'weekday') {
                $out[$dimension] = ['number' => (int) $value, 'name' => self::WEEKDAYS[(int) $value] ?? null];
            } else {
                $out[$dimension] = $value === null ? null : (string) $value;
            }
        }
        foreach ($dto->metrics as $metric) {
            $value = $row->{"m_{$metric}"};
            $out[$metric] = in_array($metric, SalesAnalyticsFields::COUNT_METRICS, true)
                ? (int) $value
                : Decimal::normalize(InvoiceAggregates::scalar($value));
        }

        return $out;
    }
}
