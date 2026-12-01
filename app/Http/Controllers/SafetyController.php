<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class SafetyController extends Controller
{
    /** Danger signs + clear actions. Reachable even before onboarding is finished. */
    public function dangerSigns(): Response
    {
        return Inertia::render('Safety/DangerSigns');
    }
}
