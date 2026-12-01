<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use NotificationChannels\WebPush\HasPushSubscriptions;

#[Fillable(['name', 'email', 'password', 'consented_at', 'consent_version', 'locale'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPushSubscriptions, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'consented_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function pregnancies(): HasMany
    {
        return $this->hasMany(Pregnancy::class);
    }

    /** One user may have many pregnancies but only one active at a time. */
    public function activePregnancy(): HasOne
    {
        return $this->hasOne(Pregnancy::class)->where('status', Pregnancy::STATUS_ACTIVE)->latestOfMany();
    }

    /** Pregnancies other mothers shared with this user (as partner). */
    public function partnerShares(): HasMany
    {
        return $this->hasMany(PregnancyShare::class, 'partner_user_id');
    }

    /** The mother's active pregnancy this user was invited to, if any. */
    public function activePartnerShare(): HasOne
    {
        return $this->hasOne(PregnancyShare::class, 'partner_user_id')
            ->where('status', PregnancyShare::STATUS_ACTIVE)
            ->whereHas('pregnancy', fn ($query) => $query->active())
            ->latestOfMany();
    }

    /**
     * The pregnancy this user works with: their own, or – as a partner – the one shared with them.
     */
    public function currentPregnancy(): ?Pregnancy
    {
        return $this->activePregnancy ?? $this->activePartnerShare?->pregnancy;
    }

    public function activeShareFor(Pregnancy $pregnancy): ?PregnancyShare
    {
        return $this->partnerShares()->active()->where('pregnancy_id', $pregnancy->id)->first();
    }
}
