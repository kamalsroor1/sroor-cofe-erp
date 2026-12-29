<?php

declare(strict_types=1);

namespace App\Actions\Copilot;

use App\DTOs\Copilot\PartyBalancesQueryDTO;
use App\Services\Reports\InvoiceAggregates;
use App\Support\Money\Decimal;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * ERP Copilot: customers or suppliers with an open balance in ONE direction, biggest first.
 *
 * The two ledgers have opposite signs: customers.current_balance > 0 means the customer owes the
 * shop, suppliers.current_balance > 0 means the shop owes the supplier. The aging reports only list
 * positive balances, so "which supplier owes us" had no source and was answered with the suppliers
 * we owe. Amounts here are always positive and the direction is explicit. `opposite` sums the other
 * direction, so an empty list can still say what the real situation is.
 *
 * A balance is company-wide (the ledger is not per branch). A user limited to some branches sees only
 * the parties with a document in one of them, like the aging reports. No phone or address is returned.
 */
final class ListPartyBalancesAction
{
    /** @return array<string, mixed> */
    public function execute(PartyBalancesQueryDTO $dto): array
    {
        $opposite = $dto->direction === 'they_owe_us' ? 'we_owe_them' : 'they_owe_us';

        $rows = $this->open($dto, $dto->direction)
            ->orderByRaw('ABS(current_balance) DESC')
            ->orderBy('id')
            ->limit($dto->limit)
            ->get(['id', 'name', 'current_balance'])
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'name' => (string) $row->name,
                'amount' => $this->positive($row->current_balance),
            ])
            ->all();

        return [
            'party' => $dto->party,
            'direction' => $dto->direction,
            'scope' => $dto->storeIds === null ? 'all_branches' : 'your_branches',
            ...$this->summary($dto, $dto->direction),
            'rows' => $rows,
            'opposite' => ['direction' => $opposite, ...$this->summary($dto, $opposite)],
        ];
    }

    private function open(PartyBalancesQueryDTO $dto, string $direction): Builder
    {
        $party = $dto->party;
        $positiveMeansTheyOwe = $party === 'customers';
        $operator = ($direction === 'they_owe_us') === $positiveMeansTheyOwe ? '>' : '<';

        return DB::table($party)->whereNull('deleted_at')->where('current_balance', $operator, 0)
            ->when($dto->storeIds !== null, function (Builder $query) use ($party, $dto): void {
                [$documents, $partyKey] = $party === 'customers' ? ['invoices', 'customer_id'] : ['purchases', 'supplier_id'];
                $query->whereExists(fn (Builder $sub) => $sub->selectRaw('1')
                    ->from($documents)
                    ->whereColumn("{$documents}.{$partyKey}", "{$party}.id")
                    ->whereNull("{$documents}.deleted_at")
                    ->whereIn("{$documents}.store_id", $dto->storeIds ?? []));
            });
    }

    /** @return array{count: int, total: string} */
    private function summary(PartyBalancesQueryDTO $dto, string $direction): array
    {
        $row = $this->open($dto, $direction)->selectRaw('COUNT(*) as parties, COALESCE(SUM(current_balance), 0) as balance')->first();

        return ['count' => (int) ($row->parties ?? 0), 'total' => $this->positive($row?->balance)];
    }

    private function positive(mixed $value): string
    {
        return ltrim(Decimal::normalize(InvoiceAggregates::scalar($value)), '-');
    }
}
