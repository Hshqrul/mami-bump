<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreKickPingRequest;
use App\Http\Requests\StoreKickSessionRequest;
use App\Models\KickSession;
use App\Models\Pregnancy;
use App\Models\User;
use App\Notifications\PartnerAlert;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class KickSessionController extends Controller
{
    public function index(Request $request): Response
    {
        $sessions = $request->user()->currentPregnancy()->kickSessions()
            ->orderByDesc('started_at')->limit(20)->get();

        return Inertia::render('Tools/Kicks', [
            'history' => $sessions->map(fn ($s) => self::present($s)),
            // A partner can follow the history but only the mother records sessions.
            'canRecord' => $request->user()->can('recordSessions', $request->user()->currentPregnancy()),
        ]);
    }

    /**
     * Receives a finished session from the device (possibly hours after it happened,
     * when the phone comes back online). Idempotent on client_uuid.
     */
    public function store(StoreKickSessionRequest $request): JsonResponse
    {
        $pregnancy = $request->user()->currentPregnancy();
        Gate::authorize('recordSessions', $pregnancy);
        $data = $request->validated();

        $existing = $pregnancy->kickSessions()->where('client_uuid', $data['client_uuid'])->first();
        if ($existing) {
            return response()->json(self::present($existing) + ['duplicate' => true]);
        }

        $timestamps = collect($data['kick_timestamps'])
            ->map(fn ($t) => CarbonImmutable::parse($t)->setTimezone(config('app.timezone'))->toIso8601String())
            ->sort()->values()->all();

        $session = $pregnancy->kickSessions()->create([
            'client_uuid' => $data['client_uuid'],
            'started_at' => CarbonImmutable::parse($data['started_at']),
            'ended_at' => CarbonImmutable::parse($data['ended_at']),
            'kick_count' => count($timestamps),
            'kick_timestamps' => $timestamps,
        ]);

        $this->notifyPartners($request, $pregnancy, $session);

        return response()->json(self::present($session) + ['duplicate' => false], 201);
    }

    /**
     * Live signal: "one more kick". Fire-and-forget from the mother's phone while she is online;
     * partners who switched on kick notifications get a push straight away. Offline kicks are not
     * queued (a late "kick" notification is meaningless) – the saved session reports them instead.
     */
    public function ping(StoreKickPingRequest $request): HttpResponse
    {
        $pregnancy = $request->user()->currentPregnancy();
        $data = $request->validated();

        // The same count of the same session is notified once, even if the phone retries.
        if (! Cache::add("kick-ping:{$pregnancy->id}:{$data['client_uuid']}:{$data['count']}", true, now()->addMinutes(10))) {
            return response()->noContent();
        }

        $partners = $this->kickWatchers($pregnancy);

        if ($partners->isNotEmpty()) {
            // Remember that this session was followed live, so saving it does not repeat the news.
            Cache::put("kick-live:{$pregnancy->id}:{$data['client_uuid']}", true, now()->addHours(6));

            Notification::send($partners, new PartnerAlert(PartnerAlert::KICK_LIVE, Str::before($request->user()->name, ' '), ['count' => $data['count']]));
        }

        return response()->noContent();
    }

    public function destroy(KickSession $kickSession): RedirectResponse
    {
        Gate::authorize('delete', $kickSession);

        $kickSession->delete();

        return back()->with('success', __('app.flash.session_deleted'));
    }

    /**
     * Partners who switched on kick notifications.
     *
     * @return Collection<int, User>
     */
    private function kickWatchers(Pregnancy $pregnancy): Collection
    {
        return $pregnancy->partners->filter(fn (User $partner) => (bool) $partner->pivot->notify_kick_sessions);
    }

    private function notifyPartners(Request $request, Pregnancy $pregnancy, KickSession $session): void
    {
        $motherName = Str::before($request->user()->name, ' ');

        // Always urgent, for every partner.
        if ($session->outcome() === KickSession::OUTCOME_RED_FLAG) {
            Notification::send($pregnancy->partners, new PartnerAlert(PartnerAlert::KICK_RED_FLAG, $motherName));

            return;
        }

        // A session followed live already told the partner about each kick, so only its finished
        // summary is added. A session recorded offline is reported once it is saved, even for one kick.
        $followedLive = Cache::has("kick-live:{$pregnancy->id}:{$session->client_uuid}");
        $worthReporting = $session->outcome() === KickSession::OUTCOME_TARGET_REACHED || ! $followedLive;
        $watchers = $this->kickWatchers($pregnancy);

        if ($session->kick_count > 0 && $worthReporting && $watchers->isNotEmpty()) {
            Notification::send($watchers, new PartnerAlert(PartnerAlert::KICK_COMPLETED, $motherName, [
                'count' => $session->kick_count,
                'minutes' => max(1, (int) round($session->durationSeconds() / 60)),
            ]));
        }
    }

    /** @return array<string, mixed> */
    public static function present(KickSession $s): array
    {
        return [
            'id' => $s->id,
            'client_uuid' => $s->client_uuid,
            'started_at' => $s->started_at->toIso8601String(),
            'ended_at' => $s->ended_at?->toIso8601String(),
            'duration_seconds' => $s->durationSeconds(),
            'kick_count' => $s->kick_count,
            'outcome' => $s->outcome(),
        ];
    }
}
