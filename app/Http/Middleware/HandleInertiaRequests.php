<?php

namespace App\Http\Middleware;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Props shared with every page.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? $user->only(['id', 'name', 'email']) : null,
            ],
            // The pregnancy the user works with: their own, or the one a mother shared with them.
            'pregnancy' => fn () => ($pregnancy = $user?->currentPregnancy())
                ? [
                    'id' => $pregnancy->id,
                    'baby_nickname' => $pregnancy->baby_nickname,
                    'edd_source' => $pregnancy->edd_source,
                    ...$pregnancy->summary(),
                ]
                : null,
            'sharing' => fn () => $this->sharing($user),
            'locale' => app()->getLocale(),
            'translations' => fn () => $this->translations(),
            'flash' => fn () => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
                'alerts' => $request->session()->get('health_alerts', []),
            ],
            'config' => [
                'health' => config('mami.health'),
                'kicks' => config('mami.kicks'),
                'contractions' => config('mami.contractions'),
                'emergencyNumber' => config('mami.emergency_number'),
                'vapidPublicKey' => config('webpush.vapid.public_key'),
            ],
        ];
    }

    /**
     * Which role the user has on the current pregnancy and what they may use.
     *
     * @return array{role: string, canHealth: bool, ownerName: ?string, partnerCount: int, shareId?: int}|null
     */
    private function sharing(?User $user): ?array
    {
        $pregnancy = $user?->currentPregnancy();

        if ($pregnancy === null) {
            return null;
        }

        if ($pregnancy->user_id === $user->id) {
            return ['role' => 'owner', 'canHealth' => true, 'ownerName' => null, 'partnerCount' => $pregnancy->shares()->count()];
        }

        return [
            'role' => 'partner',
            'canHealth' => $user->can('useHealthLog', $pregnancy),
            'ownerName' => Str::before($pregnancy->user->name, ' '),
            'partnerCount' => 0,
            'shareId' => $user->activePartnerShare->id,
        ];
    }

    /**
     * UI strings (lang/{locale}/app.php) merged over the fallback locale so the
     * React side can resolve keys with the same fallbacks as Laravel.
     *
     * @return array<string, mixed>
     */
    private function translations(): array
    {
        $loader = app('translator')->getLoader();
        // Malay is always the base, so a missing key in another locale (or a misconfigured env) never shows a raw key.
        $base = $loader->load('ms', 'app');
        $fallback = $loader->load(config('app.fallback_locale'), 'app');
        $current = $loader->load(app()->getLocale(), 'app');

        return array_replace_recursive($base, $fallback, $current);
    }
}
