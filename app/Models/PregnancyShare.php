<?php

namespace App\Models;

use Database\Factories\PregnancyShareFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lets a partner (e.g. the husband) work with the mother's active pregnancy.
 * The partner can view it and add/edit appointments; health logs only if the mother allows it.
 */
#[Fillable(['pregnancy_id', 'partner_user_id', 'label', 'status', 'can_view_health', 'notify_kick_sessions', 'invite_token_hash', 'invite_expires_at', 'accepted_at'])]
class PregnancyShare extends Model
{
    /** @use HasFactory<PregnancyShareFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACTIVE = 'active';

    /** Invitations stop working after this many days. */
    public const INVITE_VALID_DAYS = 7;

    /** Maximum partners/pending invitations per pregnancy. */
    public const MAX_PER_PREGNANCY = 3;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'can_view_health' => 'boolean',
            'notify_kick_sessions' => 'boolean',
            'invite_expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function pregnancy(): BelongsTo
    {
        return $this->belongsTo(Pregnancy::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'partner_user_id');
    }

    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    #[Scope]
    protected function pending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /** Look up a pending/active share by the plain token from the invitation link. */
    public static function findByToken(string $token): ?self
    {
        return static::where('invite_token_hash', self::hashToken($token))->first();
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isExpired(): bool
    {
        return $this->invite_expires_at !== null && $this->invite_expires_at->isPast();
    }
}
