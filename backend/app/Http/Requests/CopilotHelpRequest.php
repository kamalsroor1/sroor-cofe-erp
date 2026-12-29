<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** The help articles are the same for everyone who is signed in, so no permission is needed. */
final class CopilotHelpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'q' => ['required', 'string', 'max:200'],
            'locale' => ['nullable', 'string', 'in:ar,en'],
        ];
    }
}
