<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePartnerShareRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('pregnancyShare')) ?? false;
    }

    /**
     * Each switch can be changed on its own; at least one must be sent.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'can_view_health' => ['required_without:notify_kick_sessions', 'boolean'],
            'notify_kick_sessions' => ['required_without:can_view_health', 'boolean'],
        ];
    }
}
