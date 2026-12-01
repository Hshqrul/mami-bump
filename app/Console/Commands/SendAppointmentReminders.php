<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Notifications\AppointmentReminder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('appointments:send-reminders')]
#[Description('Send Web Push reminders for appointments that are due (scheduled every minute).')]
class SendAppointmentReminders extends Command
{
    public function handle(): int
    {
        $sent = 0;
        $maxLead = max(Appointment::REMINDER_OPTIONS);

        Appointment::query()
            ->with('pregnancy.user', 'pregnancy.partners')
            ->whereNull('completed_at')
            ->whereNull('reminder_sent_at')
            ->whereNotNull('reminder_minutes_before')
            // Only appointments whose reminder window can have opened.
            ->where('datetime', '<=', now()->addMinutes($maxLead))
            ->orderBy('datetime')
            ->chunkById(100, function ($appointments) use (&$sent) {
                foreach ($appointments as $appointment) {
                    if ($appointment->remindAt()->isFuture()) {
                        continue; // not due yet
                    }

                    // Appointment already over: don't notify, just disarm.
                    if ($appointment->datetime->isPast()) {
                        $appointment->forceFill(['reminder_sent_at' => now()])->save();

                        continue;
                    }

                    // The mother and any partner she shared the pregnancy with.
                    $recipients = collect([$appointment->pregnancy?->user])
                        ->merge($appointment->pregnancy?->partners ?? [])
                        ->filter();

                    foreach ($recipients as $recipient) {
                        if ($recipient->pushSubscriptions()->exists()) {
                            $recipient->notify(new AppointmentReminder($appointment));
                            $sent++;
                        }
                    }

                    // Mark as handled even without a subscription so it is not retried every minute.
                    $appointment->forceFill(['reminder_sent_at' => now()])->save();
                }
            });

        $this->info("Reminders sent: {$sent}");

        return self::SUCCESS;
    }
}
