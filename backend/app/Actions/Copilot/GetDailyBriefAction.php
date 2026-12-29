<?php

declare(strict_types=1);

namespace App\Actions\Copilot;

use App\DTOs\Copilot\DailyBriefQueryDTO;
use App\Models\Expense;
use App\Models\Item;
use App\Services\Reports\BalanceAging;
use App\Services\Reports\InvoiceAggregates;
use App\Services\Reports\ReportDateRange;
use App\Services\Reports\SalesReturnAggregates;
use App\Services\Settings\TenantSettings;
use Carbon\CarbonImmutable;

/**
 * The morning brief: yesterday against a usual day, debts that got old, items that ran out and an
 * unusual expense. Plain SQL figures from the same services as the reports: no AI model is called, so
 * it costs nothing, cannot invent a number and sends no data out. A line appears only when it says
 * something; the screen turns each key into a sentence and a question for the assistant.
 */
final class GetDailyBriefAction
{
    /** Yesterday is compared with the same weekday of this many weeks: a Friday is not a Monday. */
    private const WEEKS = 4;

    /** At least this many of those days must have sales before "usual" means anything. */
    private const MIN_DAYS = 2;

    /** Smaller changes are ordinary. */
    private const NOTABLE_PERCENT = '15';

    private const EXPENSE_HISTORY_DAYS = 60;

    public function __construct(
        private readonly InvoiceAggregates $invoices,
        private readonly SalesReturnAggregates $returns,
        private readonly BalanceAging $aging,
        private readonly TenantSettings $settings,
    ) {}

    /**
     * @return array{date: string, lines: list<array{key: string, tone: string, money: array<string, string>, params: array<string, int|string>}>}
     */
    public function execute(DailyBriefQueryDTO $dto): array
    {
        $yesterday = CarbonImmutable::parse($dto->today)->subDay();

        return [
            'date' => $yesterday->toDateString(),
            'lines' => array_values(array_filter([
                $this->sales($yesterday, $dto->storeId),
                $this->oldDebts($dto),
                $dto->canSeeStock ? $this->stock() : null,
                $this->expenses($yesterday, $dto->storeId),
            ])),
        ];
    }

    /** @return array{key: string, tone: string, money: array<string, string>, params: array<string, int|string>} */
    private function sales(CarbonImmutable $day, ?int $storeId): array
    {
        [$sales, $count] = $this->netSales($day, $storeId);

        $sum = '0.000';
        $days = 0;
        for ($week = 1; $week <= self::WEEKS; $week++) {
            [$usual, $invoices] = $this->netSales($day->subWeeks($week), $storeId);
            if ($invoices > 0) {
                $sum = bcadd($sum, $usual, 3);
                $days++;
            }
        }
        $average = $days >= self::MIN_DAYS ? bcdiv($sum, (string) $days, 3) : '0.000';

        if ($count === 0) {
            return $this->line('sales_none', bccomp($average, '0', 3) > 0 ? 'warn' : 'info');
        }
        if (bccomp($average, '0', 3) <= 0) {
            return $this->line('sales', 'info', ['amount' => $sales], ['invoices' => $count]);
        }

        $percent = bcmul(bcdiv(bcsub($sales, $average, 3), $average, 4), '100', 0);
        $size = ltrim($percent, '-');
        $key = match (true) {
            bccomp($size, self::NOTABLE_PERCENT) < 0 => 'sales_usual',
            str_starts_with($percent, '-') => 'sales_down',
            default => 'sales_up',
        };

        return $this->line($key, ['sales_usual' => 'info', 'sales_down' => 'warn', 'sales_up' => 'good'][$key],
            ['amount' => $sales, 'usual' => $average], ['invoices' => $count, 'percent' => $size]);
    }

    /** @return array{0: string, 1: int} net of the day's returns, as in the reports summary */
    private function netSales(CarbonImmutable $day, ?int $storeId): array
    {
        $date = $day->toDateString();
        $sold = $this->invoices->totals($date, $date, $storeId);

        return [bcsub($sold['net_total'], $this->returns->totals($date, $date, $storeId)['value'], 3), $sold['count']];
    }

    /** @return array{key: string, tone: string, money: array<string, string>, params: array<string, int|string>}|null */
    private function oldDebts(DailyBriefQueryDTO $dto): ?array
    {
        $totals = $this->aging->report(
            ['party_table' => 'customers', 'doc_table' => 'invoices', 'party_fk' => 'customer_id', 'date_column' => 'invoice_date'],
            $dto->today,
            $dto->storeId,
            1,
            1,
        )['totals'];
        $old = bcadd((string) $totals['bucket_61_90'], (string) $totals['bucket_90_plus'], 3);

        return bccomp($old, '0', 3) > 0
            ? $this->line('old_debts', 'warn', ['amount' => $old, 'total' => (string) $totals['total']])
            : null;
    }

    /** @return array{key: string, tone: string, money: array<string, string>, params: array<string, int|string>}|null */
    private function stock(): ?array
    {
        $low = fn () => $this->settings->whereLowStock(Item::query()->active());
        $out = $low()->where('current_stock', '<=', 0);
        $outCount = (clone $out)->count();
        $lowCount = $low()->count();

        if ($outCount > 0) {
            $names = $out->orderBy('current_stock')->orderBy('id')->limit(2)->pluck('name')->all();

            return $this->line('stock_out', 'bad', [], ['count' => $outCount, 'low' => $lowCount, 'names' => implode(' - ', $names)]);
        }

        return $lowCount > 0 ? $this->line('stock_low', 'warn', [], ['count' => $lowCount]) : null;
    }

    /**
     * Only a day above every day of the last two months: rent day comes every month and is not news.
     *
     * @return array{key: string, tone: string, money: array<string, string>, params: array<string, int|string>}|null
     */
    private function expenses(CarbonImmutable $day, ?int $storeId): ?array
    {
        $query = Expense::query()->when($storeId, fn ($q) => $q->where('store_id', $storeId));
        ReportDateRange::apply($query, 'expense_date', $day->subDays(self::EXPENSE_HISTORY_DAYS)->toDateString(), $day->toDateString());

        $byDay = [];
        foreach ($query->toBase()->select(['expense_date', 'amount'])->cursor() as $row) {
            $date = substr((string) $row->expense_date, 0, 10);
            $byDay[$date] = bcadd($byDay[$date] ?? '0', (string) $row->amount, 3);
        }
        $spent = $byDay[$day->toDateString()] ?? '0.000';
        unset($byDay[$day->toDateString()]);

        if (count($byDay) < self::MIN_DAYS || bccomp($spent, '0', 3) <= 0) {
            return null;
        }
        foreach ($byDay as $other) {
            if (bccomp($spent, $other, 3) <= 0) {
                return null;
            }
        }

        return $this->line('expenses_high', 'warn', ['amount' => $spent]);
    }

    /**
     * @param  array<string, string>  $money  decimal strings, formatted by the screen
     * @param  array<string, int|string>  $params
     * @return array{key: string, tone: string, money: array<string, string>, params: array<string, int|string>}
     */
    private function line(string $key, string $tone, array $money = [], array $params = []): array
    {
        return ['key' => $key, 'tone' => $tone, 'money' => $money, 'params' => $params];
    }
}
