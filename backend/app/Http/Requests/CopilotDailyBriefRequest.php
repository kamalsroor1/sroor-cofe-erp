<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** ERP Copilot: the brief sums up the reports, so it needs reports.view like them. */
final class CopilotDailyBriefRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->hasRole('admin') || $user->can('reports.view'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }

    /** Same rule as GET /items/low-stock. */
    public function canSeeStock(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->hasRole('admin') || $user->can('items.view') || $user->can('pos.access'));
    }
}
