<?php

declare(strict_types=1);

namespace App\DTOs\Copilot;

/**
 * A form the assistant filled in for the user to review and save on the normal screen. It is never
 * saved from here. Built only when the service sent something well formed that this user may save.
 */
final readonly class CopilotDraftDTO
{
    public const KIND_PURCHASE = 'purchase';

    public const KIND_EXPENSE = 'expense';

    private const MAX_LINES = 50;

    private const MAX_DRAFTS = 5;

    /** @param array<string, mixed> $fields */
    private function __construct(private string $kind, private array $fields) {}

    /** @param list<string> $allowed the drafts this user may save */
    public static function fromService(mixed $draft, array $allowed): ?self
    {
        $kind = is_array($draft) ? ($draft['kind'] ?? null) : null;
        if (! is_array($draft) || ! in_array($kind, $allowed, true)) {
            return null;
        }

        $fields = match ($kind) {
            self::KIND_PURCHASE => self::purchase($draft),
            self::KIND_EXPENSE => self::expense($draft),
            default => null,
        };

        return $fields === null ? null : new self($kind, $fields);
    }

    /**
     * @param  list<string>  $allowed
     * @return list<array<string, mixed>>
     */
    public static function listFromService(mixed $drafts, array $allowed): array
    {
        $list = [];
        foreach (array_slice(is_array($drafts) ? $drafts : [], 0, self::MAX_DRAFTS) as $draft) {
            $list[] = self::fromService($draft, $allowed)?->toArray();
        }

        return array_values(array_filter($list));
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['kind' => $this->kind, ...$this->fields];
    }

    /**
     * @param  array<mixed>  $draft
     * @return array<string, mixed>|null
     */
    private static function purchase(array $draft): ?array
    {
        $items = [];
        foreach ((array) ($draft['items'] ?? []) as $line) {
            $id = is_array($line) ? ($line['item_id'] ?? null) : null;
            if (! is_array($line) || ! is_int($id) || $id < 1 || ! self::isPositive($line['quantity'] ?? null)) {
                return null;
            }
            $items[] = ['item_id' => $id, 'name' => self::text($line['name'] ?? null), 'quantity' => (string) $line['quantity']];
        }
        if ($items === [] || count($items) > self::MAX_LINES) {
            return null;
        }
        $supplier = $draft['supplier_id'] ?? null;

        return ['supplier_id' => is_int($supplier) && $supplier > 0 ? $supplier : null, 'supplier_name' => self::text($draft['supplier_name'] ?? null), 'items' => $items];
    }

    /**
     * @param  array<mixed>  $draft
     * @return array<string, mixed>|null
     */
    private static function expense(array $draft): ?array
    {
        $title = self::text($draft['title'] ?? null);
        if ($title === '' || ! self::isPositive($draft['amount'] ?? null)) {
            return null;
        }
        $code = static fn (mixed $value, string $default): string => is_string($value) && preg_match('/^[a-z_]{1,30}$/D', $value) === 1 ? $value : $default;
        $date = $draft['date'] ?? null;

        return [
            'title' => $title,
            'amount' => (string) $draft['amount'],
            'cost_center' => $code($draft['cost_center'] ?? null, 'operational'),
            'payment_method' => $code($draft['payment_method'] ?? null, 'cash'),
            'date' => is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) === 1 ? $date : null,
        ];
    }

    private static function isPositive(mixed $value): bool
    {
        return is_string($value) && preg_match('/^\d{1,9}(\.\d{1,3})?$/D', $value) === 1 && bccomp($value, '0', 3) > 0;
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? mb_substr(trim($value), 0, 255) : '';
    }
}
