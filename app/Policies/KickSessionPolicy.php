<?php

namespace App\Policies;

use App\Models\KickSession;
use App\Models\User;

class KickSessionPolicy
{
    public function view(User $user, KickSession $session): bool
    {
        return $user->can('access', $session->pregnancy);
    }

    /** Only the mother can delete her sessions. */
    public function delete(User $user, KickSession $session): bool
    {
        return $user->can('recordSessions', $session->pregnancy);
    }
}
