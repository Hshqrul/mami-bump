<?php

namespace App\Http\Controllers;

use App\Http\Requests\HealthLogRequest;
use App\Models\HealthLog;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class HealthLogController extends Controller
{
    public function index(Request $request): Response
    {
        $pregnancy = $request->user()->currentPregnancy();
        Gate::authorize('useHealthLog', $pregnancy);

        return Inertia::render('HealthLogs/Index', [
            'recent' => $pregnancy->healthLogs()->with('creator:id,name', 'pregnancy')->orderByDesc('logged_at')->limit(20)->get()->map(fn ($l) => $this->present($l, $request)),
            // Chart data is deferred so the page paints with skeletons first.
            'series' => Inertia::defer(fn () => $pregnancy->healthLogs()
                ->orderBy('logged_at')
                ->limit(500)
                ->get(['id', 'logged_at', 'weight_kg', 'systolic', 'diastolic', 'blood_sugar_mmol', 'sugar_context'])
                ->map(fn ($l) => [
                    'id' => $l->id,
                    'logged_at' => $l->logged_at->toIso8601String(),
                    'weight_kg' => $l->weight_kg,
                    'systolic' => $l->systolic,
                    'diastolic' => $l->diastolic,
                    'blood_sugar_mmol' => $l->blood_sugar_mmol,
                    'sugar_context' => $l->sugar_context,
                ])),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('useHealthLog', $request->user()->currentPregnancy());

        return Inertia::render('HealthLogs/Form', ['log' => null, 'symptoms' => HealthLog::SYMPTOMS]);
    }

    public function store(HealthLogRequest $request): RedirectResponse
    {
        $pregnancy = $request->user()->currentPregnancy();
        Gate::authorize('useHealthLog', $pregnancy);

        $log = $pregnancy->healthLogs()->create($this->attributes($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('health-logs.index')
            ->with('success', __('app.flash.log_saved'))
            ->with('health_alerts', $log->alerts());
    }

    public function edit(Request $request, HealthLog $healthLog): Response
    {
        Gate::authorize('update', $healthLog);

        return Inertia::render('HealthLogs/Form', ['log' => $this->present($healthLog, $request), 'symptoms' => HealthLog::SYMPTOMS]);
    }

    public function update(HealthLogRequest $request, HealthLog $healthLog): RedirectResponse
    {
        Gate::authorize('update', $healthLog);

        $healthLog->update($this->attributes($request));

        return redirect()->route('health-logs.index')
            ->with('success', __('app.flash.log_saved'))
            ->with('health_alerts', $healthLog->alerts());
    }

    public function destroy(HealthLog $healthLog): RedirectResponse
    {
        Gate::authorize('delete', $healthLog);

        $healthLog->delete();

        return redirect()->route('health-logs.index')->with('success', __('app.flash.log_deleted'));
    }

    /** @return array<string, mixed> */
    private function attributes(HealthLogRequest $request): array
    {
        $d = $request->validated();
        $hasBp = filled($d['systolic'] ?? null) && filled($d['diastolic'] ?? null);
        $hasSugar = filled($d['blood_sugar_mmol'] ?? null);

        return [
            'logged_at' => filled($d['logged_at'] ?? null) ? CarbonImmutable::parse($d['logged_at'], config('app.timezone')) : now(),
            'weight_kg' => filled($d['weight_kg'] ?? null) ? round((float) $d['weight_kg'], 2) : null,
            'systolic' => $hasBp ? (int) $d['systolic'] : null,
            'diastolic' => $hasBp ? (int) $d['diastolic'] : null,
            'blood_sugar_mmol' => $hasSugar ? round((float) $d['blood_sugar_mmol'], 1) : null,
            'sugar_context' => $hasSugar ? $d['sugar_context'] : null,
            'symptoms' => array_values(array_unique($d['symptoms'] ?? [])),
            'mood' => filled($d['mood'] ?? null) ? (int) $d['mood'] : null,
            'notes' => filled($d['notes'] ?? null) ? trim($d['notes']) : null,
        ];
    }

    /** @return array<string, mixed> */
    private function present(HealthLog $l, Request $request): array
    {
        return [
            'added_by' => $l->created_by !== null && $l->created_by !== $l->pregnancy->user_id ? Str::before((string) $l->creator?->name, ' ') : null,
            'can_delete' => $request->user()->can('delete', $l),
            'id' => $l->id,
            'logged_at' => $l->logged_at->toIso8601String(),
            'logged_at_local' => $l->logged_at->format('Y-m-d\TH:i'),
            'weight_kg' => $l->weight_kg,
            'systolic' => $l->systolic,
            'diastolic' => $l->diastolic,
            'blood_sugar_mmol' => $l->blood_sugar_mmol,
            'sugar_context' => $l->sugar_context,
            'symptoms' => $l->symptoms ?? [],
            'mood' => $l->mood,
            'notes' => $l->notes,
            'alerts' => $l->alerts(),
        ];
    }
}
