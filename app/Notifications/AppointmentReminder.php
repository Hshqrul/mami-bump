<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class AppointmentReminder extends Notification
{
    public function __construct(public Appointment $appointment) {}

    /** @return array<int, class-string> */
    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(object $notifiable, Notification $notification): WebPushMessage
    {
        $locale = $notifiable->locale ?? config('app.locale');
        $when = $this->appointment->datetime->locale($locale)->isoFormat('dddd, D MMMM [pada] h:mm A');

        return (new WebPushMessage)
            ->title(__('app.notifications.appointment_title', locale: $locale))
            ->icon('/icons/icon-192.png')
            ->badge('/icons/badge-72.png')
            ->body(__('app.notifications.appointment_body', ['title' => $this->appointment->title, 'when' => $when], $locale))
            ->tag('appointment-'.$this->appointment->id)
            ->data(['url' => '/temujanji']);
    }
}
