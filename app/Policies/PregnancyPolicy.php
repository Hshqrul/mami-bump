<?php

namespace App\Policies;

use App\Models\Pregnancy;
use App\Models\User;

class PregnancyPolicy
{
    public function view(User $user, Pregnancy $pregnancy): bool
    {
        return $pregnancy->user_id === $user->id;
    }

    public function update(User $user, Pregnancy $pregnancy): bool
    {
        return $pregnancy->user_id === $user->id;
    }

    public function delete(User $user, Pregnancy $pregnancy): bool
    {
        return $pregnancy->user_id === $user->id;
    }

    /** The mother, or a partner she invited: dashboard, week info, appointments, session history. */
    public function access(User $user, Pregnancy $pregnancy): bool
    {
        return $pregnancy->user_id === $user->id || $user->activeShareFor($pregnancy) !== null;
    }

    /** Health logs: the mother, or a partner only when she switched health sharing on. */
    public function useHealthLog(User $user, Pregnancy $pregnancy): bool
    {
        return $pregnancy->user_id === $user->id || $user->activeShareFor($pregnancy)?->can_view_health === true;
    }

    /** Kick counter / contraction timer sessions are recorded on the mother's phone only. */
    public function recordSessions(User $user, Pregnancy $pregnancy): bool
    {
        return $pregnancy->user_id === $user->id;
    }

    /** Invite, change or revoke partners. */
    public function manageSharing(User $user, Pregnancy $pregnancy): bool
    {
        return $pregnancy->user_id === $user->id;
    }
}
