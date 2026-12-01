<?php

namespace App\Http\Controllers;

use App\Models\WeeklyContent;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $pregnancy = $request->user()->currentPregnancy();
        $week = $pregnancy->summary()['content_week'];
        $next = $pregnancy->appointments()->upcoming()->orderBy('datetime')->first();
        $content = WeeklyContent::where('week', $week)->first();

        return Inertia::render('Dashboard', [
            'babySize' => $content ? [
                'fruit' => $content->baby_size_fruit,
                'emoji' => $content->baby_size_emoji,
            ] : null,
            'nextAppointment' => $next ? [
                'id' => $next->id,
                'title' => $next->title,
                'type' => $next->type,
                'location' => $next->location,
                'datetime' => $next->datetime->toIso8601String(),
            ] : null,
        ]);
    }
}
