<?php

namespace App\Actions;

use App\Models\Pregnancy;
use App\Models\PregnancyShare;
use Illuminate\Support\Str;

class CreatePartnerInvite
{
    /**
     * Create a pending, single-use invitation and return the plain token (shown to the mother once;
     * only its hash is stored).
     *
     * @return array{share: PregnancyShare, token: string}
     */
    public function handle(Pregnancy $pregnancy, string $label): array
    {
        $token = Str::random(40);

        $share = $pregnancy->shares()->create([
            'label' => $label,
            'status' => PregnancyShare::STATUS_PENDING,
            'invite_token_hash' => PregnancyShare::hashToken($token),
            'invite_expires_at' => now()->addDays(PregnancyShare::INVITE_VALID_DAYS),
        ]);

        return ['share' => $share, 'token' => $token];
    }
}
