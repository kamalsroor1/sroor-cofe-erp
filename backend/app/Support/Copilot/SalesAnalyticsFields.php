<?php

declare(strict_types=1);

namespace App\Support\Copilot;

/**
 * ERP Copilot analytics layer (experimental): the closed vocabulary of the sales analytics query.
 * Every metric and dimension maps to a fixed SQL expression written here; nothing from the request
 * is ever interpolated into SQL. Figures are sales line totals of confirmed, non-deleted invoices:
 * equal to the item reports' gross_* columns, before invoice-level discounts and sales returns.
 */
final class SalesAnalyticsFields
{
    /** @var array<string, string> metric => aggregate expression */
    public const METRICS = [
        'quantity' => 'SUM(invoice_items.quantity)',
        'revenue' => 'SUM(invoice_items.total_price)',
        'cost' => 'SUM(invoice_items.quantity * invoice_items.cost_price)',
        'gross_profit' => 'SUM(invoice_items.total_price - invoice_items.quantity * invoice_items.cost_price)',
        'invoices' => 'COUNT(DISTINCT invoices.id)',
        'customers' => 'COUNT(DISTINCT invoices.customer_id)',
        'lines' => 'COUNT(invoice_items.id)',
    ];

    /** Metrics that are counts (integers), the rest are scale-3 decimal strings. */
    public const COUNT_METRICS = ['invoices', 'customers', 'lines'];

    /** @var list<string> entity dimensions: grouped by id, labelled with a name */
    public const ENTITY_DIMENSIONS = ['customer', 'item', 'category', 'cashier', 'store'];

    /** @var list<string> value dimensions: grouped by the value itself */
    public const VALUE_DIMENSIONS = ['payment_method', 'day', 'month', 'weekday'];

    public const MAX_METRICS = 4;

    public const MAX_GROUPS = 2;

    public const MAX_LIMIT = 50;

    /** top_per_group: at most N rows per first-dimension value, and this many rows in total. */
    public const MAX_TOP_PER_GROUP = 5;

    public const MAX_PER_GROUP_ROWS = 100;

    /** @return list<string> */
    public static function dimensions(): array
    {
        return [...self::ENTITY_DIMENSIONS, ...self::VALUE_DIMENSIONS];
    }

    /**
     * Grouping key expression of a dimension for the given database driver.
     */
    public static function keyExpression(string $dimension, string $driver): string
    {
        $sqlite = $driver === 'sqlite';

        return match ($dimension) {
            'customer' => 'invoices.customer_id',
            'item' => 'invoice_items.item_id',
            'category' => 'items.category_id',
            'cashier' => 'invoices.user_id',
            'store' => 'invoices.store_id',
            'payment_method' => 'invoices.payment_method',
            'day' => 'DATE(invoices.invoice_date)',
            'month' => $sqlite ? "strftime('%Y-%m', invoices.invoice_date)" : "DATE_FORMAT(invoices.invoice_date, '%Y-%m')",
            // 1 = Sunday … 7 = Saturday on both drivers.
            'weekday' => $sqlite ? "(CAST(strftime('%w', invoices.invoice_date) AS INTEGER) + 1)" : 'DAYOFWEEK(invoices.invoice_date)',
            default => throw new \InvalidArgumentException("Unknown dimension [{$dimension}]"),
        };
    }

    /**
     * Name table + column of an entity dimension (joined by id for the label).
     *
     * @return array{0: string, 1: string}
     */
    public static function labelSource(string $dimension): array
    {
        return match ($dimension) {
            'customer' => ['customers', 'name'],
            'item' => ['items', 'name'],
            'category' => ['categories', 'name'],
            'cashier' => ['users', 'name'],
            'store' => ['stores', 'name'],
            default => throw new \InvalidArgumentException("Not an entity dimension [{$dimension}]"),
        };
    }
}
