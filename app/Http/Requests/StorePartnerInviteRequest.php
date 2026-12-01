<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePartnerInviteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pregnancy = $this->user()?->currentPregnancy();

        return $pregnancy !== null && $this->user()->can('manageSharing', $pregnancy);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'label' => ['nullable', 'string', 'max:40'],
        ];
    }
}
