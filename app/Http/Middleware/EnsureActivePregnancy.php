<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Users must finish onboarding (have an active pregnancy of their own, or be invited to one) before using the app.
 */
class EnsureActivePregnancy
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->currentPregnancy() === null) {
            return redirect()->route('onboarding.show');
        }

        return $next($request);
    }
}
