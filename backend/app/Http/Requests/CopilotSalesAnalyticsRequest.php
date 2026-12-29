<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\Entitlements\PlanEnforcer;
use App\Support\Copilot\SalesAnalyticsFields;
use App\Support\CostVisibility;
use App\Support\ProfitVisibility;
use Illuminate\Validation\Validator;

/**
 * ERP Copilot analytics layer (experimental): same authorization (admin or reports.view) and the
 * same period rules as every report (FilterReportRequest: presets, no reversed range, max 366
 * days), plus the closed metric/dimension vocabulary of SalesAnalyticsFields.
 */
final class CopilotSalesAnalyticsRequest extends FilterReportRequest
{
    public function rules(): array
    {
        $metrics = implode(',', array_keys(SalesAnalyticsFields::METRICS));

        return [
            ...parent::rules(),
            'metrics' => ['nullable', 'string', 'max:120', 'regex:/^[a-z_]+(,[a-z_]+)*$/'],
            'group_by' => ['nullable', 'string', 'max:60', 'regex:/^[a-z_]+(,[a-z_]+)*$/'],
            'order_by' => ['nullable', 'string', 'in:'.$metrics],
            'direction' => ['nullable', 'in:asc,desc'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:'.SalesAnalyticsFields::MAX_LIMIT],
            'customer_id' => ['nullable', 'integer', 'min:1'],
            'item_id' => ['nullable', 'integer', 'min:1'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'cashier_id' => ['nullable', 'integer', 'min:1'],
            'payment_method' => ['nullable', 'string', 'max:30', 'alpha_dash'],
            'top_per_group' => ['nullable', 'integer', 'min:1', 'max:'.SalesAnalyticsFields::MAX_TOP_PER_GROUP],
        ];
    }

    /** @return array<int, \Closure(Validator): void> */
    public function after(): array
    {
        return [
            ...parent::after(),
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }
                $metrics = $this->listOf('metrics', 'quantity');
                $groups = $this->listOf('group_by', '');

                if (count($metrics) > SalesAnalyticsFields::MAX_METRICS || array_diff($metrics, array_keys(SalesAnalyticsFields::METRICS)) !== []) {
                    $validator->errors()->add('metrics', __('copilot.analytics.invalid_metrics'));
                }
                if (count($groups) > SalesAnalyticsFields::MAX_GROUPS || array_diff($groups, SalesAnalyticsFields::dimensions()) !== []) {
                    $validator->errors()->add('group_by', __('copilot.analytics.invalid_group_by'));
                }
                if ($this->filled('top_per_group') && count($groups) !== 2) {
                    $validator->errors()->add('top_per_group', __('copilot.analytics.top_per_group_needs_two_groups'));
                }
                $orderBy = (string) $this->input('order_by', '');
                if ($orderBy !== '' && ! in_array($orderBy, $metrics, true)) {
                    $validator->errors()->add('order_by', __('copilot.analytics.invalid_order_by'));
                }
            },
        ];
    }

    /**
     * The analytics answer must not reveal what the reports hide (ProfitVisibility): without
     * reports.advanced a shop gets the period's gross profit only, never cost, and never profit per
     * item, category, customer, cashier or branch. And a user who may not see purchase costs
     * (items.view_cost) gets neither cost nor profit of any such detail.
     */
    protected function passedValidation(): void
    {
        $metrics = $this->listOf('metrics', 'quantity');
        $detailed = array_diff($this->listOf('group_by', ''), ['day', 'month', 'weekday']) !== []
            || $this->anyFilled(['customer_id', 'item_id', 'category_id', 'cashier_id', 'payment_method']);

        if (in_array('cost', $metrics, true) || ($detailed && in_array('gross_profit', $metrics, true))) {
            app(PlanEnforcer::class)->assertFeature(ProfitVisibility::FEATURE);
        }
        if ($detailed && array_intersect(['cost', 'gross_profit'], $metrics) !== [] && ! CostVisibility::allows($this->user())) {
            abort(403, __('auth.unauthorized'));
        }
    }

    /** @return list<string> */
    private function listOf(string $key, string $default): array
    {
        $raw = (string) $this->input($key, $default);

        return array_values(array_unique(array_filter(array_map('trim', explode(',', $raw)), static fn (string $v): bool => $v !== '')));
    }
}
