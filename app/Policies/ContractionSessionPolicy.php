<?php

namespace App\Policies;

use App\Models\ContractionSession;
use App\Models\User;

class ContractionSessionPolicy
{
    public function view(User $user, ContractionSession $session): bool
    {
        return $user->can('access', $session->pregnancy);
    }

    /** Only the mother can delete her sessions. */
    public function delete(User $user, ContractionSession $session): bool
    {
        return $user->can('recordSessions', $session->pregnancy);
    }
}
