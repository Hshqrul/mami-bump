<?php

namespace App\Policies;

use App\Models\HealthLog;
use App\Models\User;

class HealthLogPolicy
{
    private function canUse(User $user, HealthLog $log): bool
    {
        return $user->can('useHealthLog', $log->pregnancy);
    }

    public function view(User $user, HealthLog $log): bool
    {
        return $this->canUse($user, $log);
    }

    public function update(User $user, HealthLog $log): bool
    {
        return $this->canUse($user, $log);
    }

    /** The mother can delete anything; a partner only the logs they added themselves. */
    public function delete(User $user, HealthLog $log): bool
    {
        return $log->pregnancy->user_id === $user->id
            || ($log->created_by === $user->id && $this->canUse($user, $log));
    }
}
