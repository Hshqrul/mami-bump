<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Reference content (shared by all users, not personal data).
 *
 * TODO(medical-review): all seeded text must be reviewed by a qualified medical
 * professional (O&G / KKM-aligned) before public launch.
 */
#[Fillable(['week', 'baby_size_fruit', 'baby_size_emoji', 'length_cm', 'weight_g', 'baby_development', 'mother_changes', 'tips'])]
class WeeklyContent extends Model
{
    use HasFactory;

    public const MIN_WEEK = 4;

    public const MAX_WEEK = 42;

    protected function casts(): array
    {
        return [
            'week' => 'integer',
            'length_cm' => 'float',
            'weight_g' => 'float',
        ];
    }
}
