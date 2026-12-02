<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/** A live "one more kick" signal sent from the mother's phone while she is online. */
class StoreKickPingRequest extends FormRequest
{
    /**
     * Only the mother records kick sessions.
     */
    public function authorize(): bool
    {
        $pregnancy = $this->user()?->currentPregnancy();

        return $pregnancy !== null && $this->user()->can('recordSessions', $pregnancy);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'client_uuid' => ['required', 'uuid'],
            'count' => ['required', 'integer', 'between:1,500'],
        ];
    }
}
