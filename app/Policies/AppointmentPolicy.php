<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    private function canAccess(User $user, Appointment $appointment): bool
    {
        return $user->can('access', $appointment->pregnancy);
    }

    public function view(User $user, Appointment $appointment): bool
    {
        return $this->canAccess($user, $appointment);
    }

    public function update(User $user, Appointment $appointment): bool
    {
        return $this->canAccess($user, $appointment);
    }

    /** The mother can delete anything; a partner only the appointments they added themselves. */
    public function delete(User $user, Appointment $appointment): bool
    {
        return $appointment->pregnancy->user_id === $user->id
            || ($appointment->created_by === $user->id && $this->canAccess($user, $appointment));
    }
}
