<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\Copilot\CopilotDraftDTO;
use App\Services\Entitlements\PlanEnforcer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** ERP Copilot (experimental): the copilot answers report questions, so it needs reports.view. */
final class AskCopilotRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->hasRole('admin') || $user->can('reports.view'));
    }

    /**
     * history: the `context` of the last replies, sent back by the screen. Nothing of it is stored here.
     * screen: the page the user has open, as a code and an id only.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'max:500'],
            'history' => ['nullable', 'array', 'max:2'],
            'history.*.question' => ['required', 'string', 'max:500'],
            'history.*.answer' => ['required', 'string', 'max:2000'],
            'history.*.names' => ['nullable', 'array', 'max:60'],
            'history.*.names.*' => ['string', 'max:200'],
            'screen' => ['nullable', 'array:name,record'],
            'screen.name' => ['required_with:screen', 'string', 'regex:/^[a-z_]{1,40}$/D'],
            'screen.record' => ['nullable', 'array:type,id'],
            'screen.record.type' => ['required_with:screen.record', Rule::in(['customer', 'supplier', 'item', 'invoice', 'stock_count'])],
            'screen.record.id' => ['required_with:screen.record', 'integer', 'min:1'],
        ];
    }

    /**
     * The forms the assistant may fill in for this user: only what they could save themselves,
     * the same rules as POST /purchases and POST /expenses.
     *
     * @return list<string>
     */
    public function allowedDrafts(PlanEnforcer $plan): array
    {
        $user = $this->user();
        $may = static fn (string $permission, string $feature): bool => $user !== null
            && ($user->hasRole('admin') || $user->can($permission)) && $plan->hasFeature($feature);

        return array_keys(array_filter([
            CopilotDraftDTO::KIND_PURCHASE => $may('purchases.create', 'purchases.manage'),
            CopilotDraftDTO::KIND_EXPENSE => $may('expenses.manage', 'expenses.manage'),
        ]));
    }
}
