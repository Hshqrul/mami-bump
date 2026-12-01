<?php

namespace App\Models;

use App\Services\HealthAlertEvaluator;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['pregnancy_id', 'created_by', 'logged_at', 'weight_kg', 'systolic', 'diastolic', 'blood_sugar_mmol', 'sugar_context', 'symptoms', 'mood', 'notes'])]
class HealthLog extends Model
{
    use HasFactory;

    public const SUGAR_CONTEXTS = ['puasa', 'selepas_makan'];

    // Symptom chip keys (labels live in the lang app.php files under health.symptom_list).
    public const SYMPTOMS = [
        'mual', 'muntah', 'sakit_kepala', 'sakit_belakang', 'bengkak', 'letih', 'kejang_kaki',
        'pedih_ulu_hati', 'sembelit', 'pening', 'sesak_nafas', 'kerap_kencing', 'kontraksi_ringan', 'sukar_tidur',
    ];

    protected function casts(): array
    {
        return [
            'logged_at' => 'datetime',
            'weight_kg' => 'float',
            'blood_sugar_mmol' => 'float',
            'systolic' => 'integer',
            'diastolic' => 'integer',
            'mood' => 'integer',
            'symptoms' => 'array',
        ];
    }

    public function pregnancy(): BelongsTo
    {
        return $this->belongsTo(Pregnancy::class);
    }

    /** Who added it (null = the mother). */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return list<string> gentle warning codes (see HealthAlertEvaluator) */
    public function alerts(): array
    {
        return HealthAlertEvaluator::evaluate($this->systolic, $this->diastolic, $this->blood_sugar_mmol, $this->sugar_context);
    }
}
