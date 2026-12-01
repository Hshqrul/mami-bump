<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreKickSessionRequest;
use App\Models\KickSession;
use App\Notifications\PartnerAlert;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $motherName = Str::before($request->user()->name, ' ');

        match ($session->outcome()) {
            // Always urgent, for every partner.
            KickSession::OUTCOME_RED_FLAG => Notification::send($pregnancy->partners, new PartnerAlert(PartnerAlert::KICK_RED_FLAG, $motherName)),
            // Quiet update, only for partners the mother chose to keep informed.
            KickSession::OUTCOME_TARGET_REACHED => Notification::send(
                $pregnancy->partners->filter(fn ($partner) => (bool) $partner->pivot->notify_kick_sessions),
                new PartnerAlert(PartnerAlert::KICK_COMPLETED, $motherName, [
                    'count' => $session->kick_count,
                    'minutes' => max(1, (int) round($session->durationSeconds() / 60)),
                ]),
            ),
            default => null,
        };

        return response()->json(self::present($session) + ['duplicate' => false], 201);
    }

    public function destroy(KickSession $kickSession): RedirectResponse
    {
        Gate::authorize('delete', $kickSession);

        $kickSession->delete();

        return back()->with('success', __('app.flash.session_deleted'));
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
