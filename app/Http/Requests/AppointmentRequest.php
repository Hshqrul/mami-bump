<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Shared by create and update. Ownership is enforced by the policy in the controller. */
class AppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(Appointment::TYPES)],
            'location' => ['nullable', 'string', 'max:160'],
            'datetime' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'reminder_minutes_before' => ['nullable', 'integer', Rule::in(Appointment::REMINDER_OPTIONS)],
        ];
    }
}
