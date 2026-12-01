<?php

namespace Database\Factories;

use App\Models\Pregnancy;
use App\Models\PregnancyShare;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PregnancyShare>
 */
class PregnancyShareFactory extends Factory
{
    /**
     * Define the model's default state: an accepted partner without health-log access.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pregnancy_id' => Pregnancy::factory(),
            'partner_user_id' => User::factory(),
            'label' => 'Suami',
            'status' => PregnancyShare::STATUS_ACTIVE,
            'can_view_health' => false,
            'accepted_at' => now(),
        ];
    }

    public function withHealthAccess(): static
    {
        return $this->state(['can_view_health' => true]);
    }

    public function notifyingKickSessions(): static
    {
        return $this->state(['notify_kick_sessions' => true]);
    }

    /** An invitation that has not been accepted yet; pass the plain token to build its link. */
    public function pending(string $token = 'test-invite-token'): static
    {
        return $this->state([
            'partner_user_id' => null,
            'status' => PregnancyShare::STATUS_PENDING,
            'accepted_at' => null,
            'invite_token_hash' => PregnancyShare::hashToken($token),
            'invite_expires_at' => now()->addDays(PregnancyShare::INVITE_VALID_DAYS),
        ]);
    }

    public function expired(): static
    {
        return $this->state(['invite_expires_at' => now()->subMinute()]);
    }
}
