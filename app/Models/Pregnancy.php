<?php

namespace App\Models;

use App\Services\PregnancyCalculator;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'lmp_date', 'edd_date', 'edd_source', 'baby_nickname', 'status'])]
class Pregnancy extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_ENDED = 'ended';

    protected function casts(): array
    {
        return [
            'lmp_date' => 'date',
            'edd_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function healthLogs(): HasMany
    {
        return $this->hasMany(HealthLog::class);
    }

    public function kickSessions(): HasMany
    {
        return $this->hasMany(KickSession::class);
    }

    public function contractionSessions(): HasMany
    {
        return $this->hasMany(ContractionSession::class);
    }

    public function shares(): HasMany
    {
        return $this->hasMany(PregnancyShare::class);
    }

    /** Partners with an accepted invitation. */
    public function partners(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'pregnancy_shares', 'pregnancy_id', 'partner_user_id')
            ->wherePivot('status', PregnancyShare::STATUS_ACTIVE)
            ->withPivot('can_view_health', 'notify_kick_sessions');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /** @return array<string, mixed> */
    public function summary(): array
    {
        return app(PregnancyCalculator::class)->summarize($this->lmp_date);
    }
}
