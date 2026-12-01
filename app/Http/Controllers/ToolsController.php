<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** "Alat" tab: hub for the kick counter and contraction timer. */
class ToolsController extends Controller
{
    public function index(Request $request): Response
    {
        $pregnancy = $request->user()->currentPregnancy();
        $lastKick = $pregnancy->kickSessions()->orderByDesc('started_at')->first();
        $lastContraction = $pregnancy->contractionSessions()->with('contractions')->orderByDesc('started_at')->first();

        return Inertia::render('Tools/Index', [
            'lastKick' => $lastKick ? KickSessionController::present($lastKick) : null,
            'lastContraction' => $lastContraction ? ContractionSessionController::present($lastContraction) : null,
        ]);
    }
}
