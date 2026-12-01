<?php

namespace App\Http\Controllers;

use App\Http\Requests\AppointmentRequest;
use App\Models\Appointment;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AppointmentController extends Controller
{
    public function index(Request $request): Response
    {
        $pregnancy = $request->user()->currentPregnancy();

        return Inertia::render('Appointments/Index', [
            'upcoming' => $pregnancy->appointments()->with('creator:id,name', 'pregnancy')->upcoming()->orderBy('datetime')->get()->map(fn ($a) => $this->present($a, $request)),
            'past' => $pregnancy->appointments()->with('creator:id,name', 'pregnancy')->past()->orderByDesc('datetime')->limit(50)->get()->map(fn ($a) => $this->present($a, $request)),
            'types' => Appointment::TYPES,
            'reminderOptions' => Appointment::REMINDER_OPTIONS,
        ]);
    }

    public function store(AppointmentRequest $request): RedirectResponse
    {
        $request->user()->currentPregnancy()->appointments()->create($this->attributes($request) + ['created_by' => $request->user()->id]);

        return back()->with('success', __('app.flash.appointment_saved'));
    }

    public function update(AppointmentRequest $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('update', $appointment);

        $attributes = $this->attributes($request);

        // Moving the time or reminder re-arms the reminder.
        if ($appointment->datetime->ne($attributes['datetime']) || $appointment->reminder_minutes_before !== $attributes['reminder_minutes_before']) {
            $attributes['reminder_sent_at'] = null;
        }

        $appointment->update($attributes);

        return back()->with('success', __('app.flash.appointment_saved'));
    }

    /** Toggle completed / not completed. */
    public function complete(Appointment $appointment): RedirectResponse
    {
        Gate::authorize('update', $appointment);

        $appointment->update(['completed_at' => $appointment->completed_at ? null : now()]);

        return back();
    }

    public function destroy(Appointment $appointment): RedirectResponse
    {
        Gate::authorize('delete', $appointment);

        $appointment->delete();

        return back()->with('success', __('app.flash.appointment_deleted'));
    }

    /** @return array<string, mixed> */
    private function attributes(AppointmentRequest $request): array
    {
        $data = $request->validated();
        // The browser sends a local (Kuala Lumpur) wall-clock time.
        $data['datetime'] = CarbonImmutable::parse($data['datetime'], config('app.timezone'));
        $data['location'] = filled($data['location'] ?? null) ? trim($data['location']) : null;
        $data['notes'] = filled($data['notes'] ?? null) ? trim($data['notes']) : null;
        $data['reminder_minutes_before'] = isset($data['reminder_minutes_before']) ? (int) $data['reminder_minutes_before'] : null;

        return $data;
    }

    /** @return array<string, mixed> */
    private function present(Appointment $a, Request $request): array
    {
        return [
            // Shown as "ditambah oleh …" when someone other than the mother created it.
            'added_by' => $a->created_by !== null && $a->created_by !== $a->pregnancy->user_id ? Str::before((string) $a->creator?->name, ' ') : null,
            'can_delete' => $request->user()->can('delete', $a),
            'id' => $a->id,
            'title' => $a->title,
            'type' => $a->type,
            'location' => $a->location,
            'datetime' => $a->datetime->toIso8601String(),
            'datetime_local' => $a->datetime->format('Y-m-d\TH:i'),
            'notes' => $a->notes,
            'reminder_minutes_before' => $a->reminder_minutes_before,
            'completed_at' => $a->completed_at?->toIso8601String(),
        ];
    }
}
