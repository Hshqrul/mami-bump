<?php

namespace App\Http\Controllers;

use App\Models\PregnancyShare;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** The husband's side: open the link, sign in (or register), accept. */
class PartnerInvitationController extends Controller
{
    public function show(Request $request, string $token): Response|RedirectResponse
    {
        $user = $request->user();

        if (! $user) {
            // Come back to this link after logging in or registering.
            return redirect()->guest(route('register'));
        }

        $share = PregnancyShare::findByToken($token);
        $state = $this->stateFor($user, $share);

        return Inertia::render('Invitation/Show', [
            'state' => $state,
            'token' => $state === 'ready' ? $token : null,
            'ownerName' => $state === 'ready' ? Str::before($share->pregnancy->user->name, ' ') : null,
            'label' => $share?->label,
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $user = $request->user();

        $accepted = DB::transaction(function () use ($user, $token): bool {
            $share = PregnancyShare::lockForUpdate()->where('invite_token_hash', PregnancyShare::hashToken($token))->first();

            if ($this->stateFor($user, $share) !== 'ready') {
                return false;
            }

            // Single use: the token is cleared as soon as it is accepted.
            $share->update([
                'partner_user_id' => $user->id,
                'status' => PregnancyShare::STATUS_ACTIVE,
                'accepted_at' => now(),
                'invite_token_hash' => null,
                'invite_expires_at' => null,
            ]);

            return true;
        });

        return $accepted
            ? redirect()->route('dashboard')->with('success', __('app.flash.partner_joined'))
            : redirect()->route('partner.invitation.show', $token);
    }

    /**
     * ready | invalid | expired | own | busy
     */
    private function stateFor(User $user, ?PregnancyShare $share): string
    {
        return match (true) {
            $share === null || ! $share->isPending() => 'invalid',
            $share->isExpired() => 'expired',
            $share->pregnancy->user_id === $user->id => 'own',
            // To keep one clear context per account, a user with their own pregnancy or another share can't join.
            $user->currentPregnancy() !== null => 'busy',
            default => 'ready',
        };
    }
}
