<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreContractionSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'client_uuid' => ['required', 'uuid'],
            'started_at' => ['required', 'date'],
            'ended_at' => ['required', 'date', 'after_or_equal:started_at'],
            'contractions' => ['present', 'array', 'max:300'],
            'contractions.*.started_at' => ['required', 'date'],
            'contractions.*.ended_at' => ['nullable', 'date', 'after_or_equal:contractions.*.started_at'],
        ];
    }
}
