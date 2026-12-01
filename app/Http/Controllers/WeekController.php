<?php

namespace App\Http\Controllers;

use App\Models\WeeklyContent;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WeekController extends Controller
{
    /** Week-by-week info. Opens on the current week unless a week is given. */
    public function index(Request $request, ?int $week = null): Response
    {
        $summary = $request->user()->currentPregnancy()->summary();
        $current = $summary['content_week'];

        $initial = max(WeeklyContent::MIN_WEEK, min(WeeklyContent::MAX_WEEK, $week ?? $current));

        return Inertia::render('Weeks/Index', [
            'currentWeek' => $current,
            'initialWeek' => $initial,
            // Deferred so the page shell + skeleton show instantly.
            'weeks' => Inertia::defer(fn () => WeeklyContent::query()
                ->orderBy('week')
                ->get(['week', 'baby_size_fruit', 'baby_size_emoji', 'length_cm', 'weight_g', 'baby_development', 'mother_changes', 'tips'])),
        ]);
    }
}
