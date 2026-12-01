<?php

namespace App\Http\Controllers;

use App\Services\UserDataExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** PDPA 2010: access (export) and erasure (delete account). Always scoped to the signed-in user. */
class PrivacyController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Profile/Data', [
            'consent' => ['at' => $user->consented_at?->toIso8601String(), 'version' => $user->consent_version],
        ]);
    }

    public function exportJson(Request $request, UserDataExporter $exporter): StreamedResponse
    {
        $data = $exporter->toArray($request->user());

        return response()->streamDownload(
            fn () => print json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'mami-bump-data-'.now()->format('Ymd').'.json',
            ['Content-Type' => 'application/json; charset=utf-8'],
        );
    }

    public function exportCsv(Request $request, UserDataExporter $exporter): BinaryFileResponse
    {
        $path = $exporter->toCsvZip($request->user());

        return response()->download($path, 'mami-bump-data-'.now()->format('Ymd').'.zip', ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend();
    }

    public function deletePage(): Response
    {
        return Inertia::render('Profile/DeleteAccount');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
            'confirmation' => ['required', Rule::in([__('app.data.delete_confirm_word')])],
        ]);

        $user = $request->user();

        // Log out first: logout() rotates the remember token and *saves* the user, which would
        // re-insert a row that had already been deleted.
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        DB::transaction(function () use ($user) {
            $user->pushSubscriptions()->delete();
            // Pregnancies -> appointments, health logs, kick/contraction sessions are removed by FK cascade.
            $user->delete();
        });

        return redirect('/')->with('success', __('app.data.deleted'));
    }
}
