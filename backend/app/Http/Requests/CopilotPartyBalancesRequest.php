<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\Copilot\PartyBalancesQueryDTO;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** ERP Copilot: debt totals are for report readers only (same rule as the aging reports). */
final class CopilotPartyBalancesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->hasRole('admin') || $user->can('reports.view'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'party' => ['required', 'string', Rule::in(PartyBalancesQueryDTO::PARTIES)],
            'direction' => ['required', 'string', Rule::in(PartyBalancesQueryDTO::DIRECTIONS)],
            'limit' => ['nullable', 'integer', 'min:1', 'max:'.PartyBalancesQueryDTO::MAX_LIMIT],
        ];
    }
}
