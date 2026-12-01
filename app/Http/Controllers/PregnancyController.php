<?php

namespace App\Http\Controllers;

use App\Actions\StartPregnancy;
use App\Http\Requests\StorePregnancyRequest;
use App\Models\Pregnancy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PregnancyController extends Controller
{
    /** Correct the dates / nickname of the current pregnancy. */
    public function update(StorePregnancyRequest $request, Pregnancy $pregnancy, StartPregnancy $start): RedirectResponse
    {
        Gate::authorize('update', $pregnancy);

        [$lmp, $edd] = $start->datesFor($request->validated('source'), $request->validated('date'));

        $pregnancy->update([
            'lmp_date' => $lmp->toDateString(),
            'edd_date' => $edd->toDateString(),
            'edd_source' => $request->validated('source'),
            'baby_nickname' => filled($request->validated('baby_nickname')) ? trim($request->validated('baby_nickname')) : null,
        ]);

        return back()->with('success', __('app.flash.pregnancy_updated'));
    }

    /** Mark the pregnancy as delivered (then the user may start a new one). */
    public function deliver(Request $request, Pregnancy $pregnancy): RedirectResponse
    {
        Gate::authorize('update', $pregnancy);

        $pregnancy->update(['status' => Pregnancy::STATUS_DELIVERED]);

        return redirect()->route('onboarding.show');
    }
}
