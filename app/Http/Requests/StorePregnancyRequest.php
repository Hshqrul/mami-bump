<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePregnancyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $today = now()->startOfDay();
        $isLmp = $this->input('source') === 'lmp';

        return [
            'source' => ['required', Rule::in(['lmp', 'doctor'])],
            // LMP: not in the future and at most ~42 weeks (294 days) ago.
            // EDD: not in the past and at most 280 days ahead.
            'date' => $isLmp
                ? ['required', 'date', 'before_or_equal:today', 'after_or_equal:'.$today->copy()->subDays(294)->toDateString()]
                : ['required', 'date', 'after_or_equal:'.$today->copy()->subDays(14)->toDateString(), 'before_or_equal:'.$today->copy()->addDays(280)->toDateString()],
            'baby_nickname' => ['nullable', 'string', 'max:40'],
            // Medical disclaimer must be acknowledged during onboarding (creation) only.
            'accept_disclaimer' => $this->isMethod('post') ? ['accepted'] : ['nullable'],
        ];
    }
}
