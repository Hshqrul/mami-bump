<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * Urgent Web Push to the partner when the mother's phone syncs a session that needs attention.
 */
class PartnerAlert extends Notification
{
    public const KICK_RED_FLAG = 'kick_red_flag';

    public const CONTRACTION_511 = 'contraction_511';

    public function __construct(public string $kind, public string $motherName) {}

    /**
     * @return array<int, class-string>
     */
    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(object $notifiable, Notification $notification): WebPushMessage
    {
        $locale = $notifiable->locale ?? config('app.locale');
        $replace = ['name' => $this->motherName];

        return (new WebPushMessage)
            ->title(__("app.notifications.partner.{$this->kind}_title", $replace, $locale))
            ->icon('/icons/icon-192.png')
            ->badge('/icons/badge-72.png')
            ->body(__("app.notifications.partner.{$this->kind}_body", $replace, $locale))
            ->tag("partner-{$this->kind}")
            ->requireInteraction()
            ->options(['urgency' => 'high', 'TTL' => 3600])
            ->data(['url' => $this->kind === self::KICK_RED_FLAG ? '/alat/sepakan' : '/alat/kontraksi']);
    }
}
