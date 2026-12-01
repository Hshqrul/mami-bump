<?php

namespace App\Policies;

use App\Models\PregnancyShare;
use App\Models\User;

class PregnancySharePolicy
{
    /** Only the mother changes what a partner may see. */
    public function update(User $user, PregnancyShare $pregnancyShare): bool
    {
        return $pregnancyShare->pregnancy->user_id === $user->id;
    }

    /** The mother can revoke access; a partner can leave. */
    public function delete(User $user, PregnancyShare $pregnancyShare): bool
    {
        return $pregnancyShare->pregnancy->user_id === $user->id
            || $pregnancyShare->partner_user_id === $user->id;
    }
}
