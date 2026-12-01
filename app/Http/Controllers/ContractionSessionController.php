<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContractionSessionRequest;
use App\Models\ContractionSession;
use App\Notifications\PartnerAlert;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ContractionSessionController extends Controller
{
    public function index(Request $request): Response
    {
        $sessions = $request->user()->currentPregnancy()->contractionSessions()
            ->with('contractions')->orderByDesc('started_at')->limit(10)->get();

        return Inertia::render('Tools/Contractions', [
            'history' => $sessions->map(fn ($s) => self::present($s)),
            'canRecord' => $request->user()->can('recordSessions', $request->user()->currentPregnancy()),
        ]);
    }

    /** Idempotent on client_uuid so an offline queue can be re-sent safely. */
    public function store(StoreContractionSessionRequest $request): JsonResponse
    {
        $pregnancy = $request->user()->currentPregnancy();
        Gate::authorize('recordSessions', $pregnancy);
        $data = $request->validated();

        $existing = $pregnancy->contractionSessions()->with('contractions')->where('client_uuid', $data['client_uuid'])->first();
        if ($existing) {
            return response()->json(self::present($existing) + ['duplicate' => true]);
        }

        $session = DB::transaction(function () use ($pregnancy, $data) {
            $session = $pregnancy->contractionSessions()->create([
                'client_uuid' => $data['client_uuid'],
                'started_at' => CarbonImmutable::parse($data['started_at']),
                'ended_at' => CarbonImmutable::parse($data['ended_at']),
            ]);

            $session->contractions()->createMany(collect($data['contractions'])->map(fn ($c) => [
                'started_at' => CarbonImmutable::parse($c['started_at']),
                'ended_at' => filled($c['ended_at'] ?? null) ? CarbonImmutable::parse($c['ended_at']) : null,
            ])->all());

            return $session->load('contractions');
        });

        $presented = self::present($session);

        if ($presented['pattern_511']) {
            Notification::send($pregnancy->partners, new PartnerAlert(PartnerAlert::CONTRACTION_511, Str::before($request->user()->name, ' ')));
        }

        return response()->json($presented + ['duplicate' => false], 201);
    }

    public function destroy(ContractionSession $contractionSession): RedirectResponse
    {
        Gate::authorize('delete', $contractionSession);

        $contractionSession->delete();

        return back()->with('success', __('app.flash.session_deleted'));
    }

    /** @return array<string, mixed> */
    public static function present(ContractionSession $s): array
    {
        $analysis = $s->analysis();

        return [
            'id' => $s->id,
            'client_uuid' => $s->client_uuid,
            'started_at' => $s->started_at->toIso8601String(),
            'ended_at' => $s->ended_at?->toIso8601String(),
            'contraction_count' => $s->contractions->count(),
            'average_duration_seconds' => $analysis['average_duration_seconds'],
            'average_interval_seconds' => $analysis['average_interval_seconds'],
            'pattern_511' => $analysis['detected'],
        ];
    }
}
