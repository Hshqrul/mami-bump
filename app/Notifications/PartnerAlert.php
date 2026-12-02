<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * Web Push to the partner when the mother's phone reports something.
 * Red-flag / 5-1-1 alerts are urgent; kick updates (live ping, session saved) are calm
 * and share one notification slot, so the partner sees a single updating notification.
 */
class PartnerAlert extends Notification
{
    public const KICK_RED_FLAG = 'kick_red_flag';

    /** One more kick, sent live while the mother's phone is online. */
    public const KICK_LIVE = 'kick_live';

    /** A kick session was saved (summary). */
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
        return in_array($this->kind, [self::KICK_RED_FLAG, self::CONTRACTION_511], true);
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
            ->tag($this->tag())
            ->data(['url' => $this->kind === self::CONTRACTION_511 ? '/alat/kontraksi' : '/alat/sepakan']);

        return match (true) {
            $this->isUrgent() => $message->requireInteraction()->options(['urgency' => 'high', 'TTL' => 3600]),
            // Replace the previous kick notification but still alert (sound/vibration) each time;
            // a stale "one more kick" is useless after a few minutes.
            default => $message->renotify()->options(['urgency' => 'normal', 'TTL' => 300]),
        };
    }

    /** Kick updates reuse one slot so they replace each other instead of piling up. */
    private function tag(): string
    {
        return in_array($this->kind, [self::KICK_LIVE, self::KICK_COMPLETED], true) ? 'partner-kick' : "partner-{$this->kind}";
    }
}
