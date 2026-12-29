<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Actions\Reports\GetItemsProfitabilityReportAction;
use Illuminate\Validation\Rule;

/** GET /reports/top-items: the report filters plus the ranking (default revenue). */
final class TopItemsReportRequest extends FilterReportRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'sort_by' => ['nullable', 'string', Rule::in(array_keys(GetItemsProfitabilityReportAction::SORTS))],
        ];
    }
}
