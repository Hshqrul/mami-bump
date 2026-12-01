<?php

namespace App\Http\Requests;

use App\Models\HealthLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class HealthLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'logged_at' => ['nullable', 'date', 'before_or_equal:'.now()->addMinutes(10)->toDateTimeString()],
            'weight_kg' => ['nullable', 'numeric', 'between:20,250'],
            'systolic' => ['nullable', 'integer', 'between:50,260', 'required_with:diastolic'],
            'diastolic' => ['nullable', 'integer', 'between:30,160', 'required_with:systolic'],
            'blood_sugar_mmol' => ['nullable', 'numeric', 'between:1,40', 'required_with:sugar_context'],
            'sugar_context' => ['nullable', Rule::in(HealthLog::SUGAR_CONTEXTS), 'required_with:blood_sugar_mmol'],
            'symptoms' => ['nullable', 'array', 'max:'.count(HealthLog::SYMPTOMS)],
            'symptoms.*' => ['string', Rule::in(HealthLog::SYMPTOMS)],
            'mood' => ['nullable', 'integer', 'between:1,5'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $d = $this->input();

                if (filled($d['systolic'] ?? null) && filled($d['diastolic'] ?? null) && (int) $d['systolic'] <= (int) $d['diastolic']) {
                    $validator->errors()->add('systolic', __('app.health.errors.systolic_gt_diastolic'));
                }

                $hasAny = filled($d['weight_kg'] ?? null) || filled($d['systolic'] ?? null) || filled($d['blood_sugar_mmol'] ?? null)
                    || filled($d['mood'] ?? null) || filled($d['symptoms'] ?? null) || filled($d['notes'] ?? null);

                if (! $hasAny) {
                    $validator->errors()->add('weight_kg', __('app.health.errors.empty'));
                }
            },
        ];
    }
}
