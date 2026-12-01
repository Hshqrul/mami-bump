<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * Web Push to the partner when the mother's phone syncs a session.
 * Red-flag / 5-1-1 alerts are urgent; "kick session completed" is an optional, quiet update.
 */
class PartnerAlert extends Notification
{
    public const KICK_RED_FLAG = 'kick_red_flag';

    public const KICK_COMPLETED = 'kick_completed';

    public const CONTRACTION_511 = 'contraction_511';

    /**
     * @param  array<string, string|int>  $details  extra placeholders for the message (e.g. count, minutes)
     */
    public function __construct(public string $kind, public string $motherName, public array $details = []) {}

    /**
     * @return array<int, class-string>
     */
    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function isUrgent(): bool
    {
        return $this->kind !== self::KICK_COMPLETED;
    }

    public function toWebPush(object $notifiable, Notification $notification): WebPushMessage
    {
        $locale = $notifiable->locale ?? config('app.locale');
        $replace = ['name' => $this->motherName] + $this->details;

        $message = (new WebPushMessage)
            ->title(__("app.notifications.partner.{$this->kind}_title", $replace, $locale))
            ->icon('/icons/icon-192.png')
            ->badge('/icons/badge-72.png')
            ->body(__("app.notifications.partner.{$this->kind}_body", $replace, $locale))
            ->tag("partner-{$this->kind}")
            ->data(['url' => $this->kind === self::CONTRACTION_511 ? '/alat/kontraksi' : '/alat/sepakan']);

        return $this->isUrgent()
            ? $message->requireInteraction()->options(['urgency' => 'high', 'TTL' => 3600])
            : $message->options(['urgency' => 'normal', 'TTL' => 3600]);
    }
}
