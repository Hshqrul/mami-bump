<?php

namespace App\Http\Controllers;

use App\Actions\StartPregnancy;
use App\Http\Requests\StorePregnancyRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OnboardingController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        if ($request->user()->currentPregnancy()) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('Onboarding/Index');
    }

    public function store(StorePregnancyRequest $request, StartPregnancy $start): RedirectResponse
    {
        $start->handle(
            $request->user(),
            $request->validated('source'),
            $request->validated('date'),
            $request->validated('baby_nickname'),
        );

        return redirect()->route('onboarding.complete');
    }

    /** Step 3: summary of what was calculated. */
    public function complete(Request $request): Response|RedirectResponse
    {
        if (! $request->user()->activePregnancy) {
            return redirect()->route('onboarding.show');
        }

        return Inertia::render('Onboarding/Complete');
    }
}
