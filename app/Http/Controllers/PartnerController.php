<?php

namespace App\Http\Controllers;

use App\Actions\CreatePartnerInvite;
use App\Http\Requests\StorePartnerInviteRequest;
use App\Http\Requests\UpdatePartnerShareRequest;
use App\Models\PregnancyShare;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** The mother manages who may follow her pregnancy; a partner can leave. */
class PartnerController extends Controller
{
    public function index(Request $request): Response
    {
        $pregnancy = $request->user()->currentPregnancy();
        Gate::authorize('manageSharing', $pregnancy);

        return Inertia::render('Partner/Index', [
            'shares' => $pregnancy->shares()->with('partner:id,name')->orderBy('id')->get()->map(fn (PregnancyShare $share) => [
                'id' => $share->id,
                'label' => $share->label,
                'status' => $share->status,
                'partner_name' => $share->partner?->name,
                'can_view_health' => $share->can_view_health,
                'notify_kick_sessions' => $share->notify_kick_sessions,
                'expires_at' => $share->invite_expires_at?->toIso8601String(),
                'expired' => $share->isPending() && $share->isExpired(),
            ]),
            'max' => PregnancyShare::MAX_PER_PREGNANCY,
            // One-time link right after creating an invitation (the token is never stored in clear).
            // pull() – not flash – so background requests (prefetch, offline warm-up) can't consume it.
            'inviteLink' => $request->session()->pull('invite_link'),
        ]);
    }

    public function store(StorePartnerInviteRequest $request, CreatePartnerInvite $createInvite): RedirectResponse
    {
        $pregnancy = $request->user()->currentPregnancy();

        if ($pregnancy->shares()->count() >= PregnancyShare::MAX_PER_PREGNANCY) {
            return back()->with('error', __('app.partner.limit_reached'));
        }

        ['token' => $token] = $createInvite->handle($pregnancy, trim((string) $request->validated('label')) ?: __('app.partner.default_label'));

        $request->session()->put('invite_link', route('partner.invitation.show', $token));

        return back();
    }

    public function update(UpdatePartnerShareRequest $request, PregnancyShare $pregnancyShare): RedirectResponse
    {
        $pregnancyShare->update(collect($request->validated())->map(fn ($value) => filter_var($value, FILTER_VALIDATE_BOOLEAN))->all());

        return back()->with('success', __('app.flash.partner_updated'));
    }

    public function destroy(Request $request, PregnancyShare $pregnancyShare): RedirectResponse
    {
        Gate::authorize('delete', $pregnancyShare);

        $leaving = $pregnancyShare->partner_user_id === $request->user()->id;
        $pregnancyShare->delete();

        // A partner who leaves no longer has a pregnancy to work with.
        return $leaving
            ? redirect()->route('onboarding.show')->with('success', __('app.flash.partner_left'))
            : back()->with('success', __('app.flash.partner_removed'));
    }
}
