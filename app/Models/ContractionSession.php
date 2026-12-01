<?php

namespace App\Models;

use App\Services\ContractionAnalyzer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['pregnancy_id', 'client_uuid', 'started_at', 'ended_at'])]
class ContractionSession extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function pregnancy(): BelongsTo
    {
        return $this->belongsTo(Pregnancy::class);
    }

    public function contractions(): HasMany
    {
        return $this->hasMany(Contraction::class)->orderBy('started_at');
    }

    /** @return array<string, mixed> */
    public function analysis(): array
    {
        return app(ContractionAnalyzer::class)->analyze(
            $this->contractions->map(fn (Contraction $c) => [$c->started_at, $c->ended_at])->all()
        );
    }
}
