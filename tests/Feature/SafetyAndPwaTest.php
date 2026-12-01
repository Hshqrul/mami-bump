<?php

use App\Models\Pregnancy;
use App\Models\User;

test('the danger signs page renders for a signed-in user', function () {
    $user = User::factory()->create();
    Pregnancy::factory()->for($user)->create();

    $this->actingAs($user)->get('/tanda-bahaya')->assertOk()->assertInertia(fn ($p) => $p->component('Safety/DangerSigns'));
});

test('danger signs requires login', function () {
    $this->get('/tanda-bahaya')->assertRedirect('/login');
});

test('every danger sign from the spec has Bahasa Melayu content and an action', function () {
    $items = __('app.danger.items', locale: 'ms');

    expect(array_keys($items))->toBe(['bleeding', 'water_breaking', 'severe_headache', 'severe_swelling', 'reduced_movement', 'high_fever', 'severe_pain']);

    foreach ($items as $sign) {
        expect($sign['title'])->not->toBeEmpty()
            ->and($sign['action'])->not->toBeEmpty()
            ->and($sign['level'])->toBeIn(['emergency', 'urgent']);
    }
});

test('the web manifest is installable', function () {
    $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

    expect($manifest['name'])->toBe('Mami Bump')
        ->and($manifest['display'])->toBe('standalone')
        ->and($manifest['lang'])->toBe('ms')
        ->and($manifest['start_url'])->toStartWith('/utama');

    $sizes = collect($manifest['icons'])->pluck('sizes')->all();
    expect($sizes)->toContain('192x192')->toContain('512x512');

    foreach ($manifest['icons'] as $icon) {
        expect(file_exists(public_path(ltrim($icon['src'], '/'))))->toBeTrue("missing {$icon['src']}");
    }
});

test('the service worker handles offline caching and push, and caches the offline tools', function () {
    $sw = file_get_contents(public_path('sw.js'));

    expect($sw)->toContain("addEventListener('fetch'")
        ->toContain("addEventListener('push'")
        ->toContain('/alat/sepakan')
        ->toContain('/alat/kontraksi')
        ->toContain('/offline.html');
    expect(file_exists(public_path('offline.html')))->toBeTrue();
});

test('the app shell links the manifest and respects the notch', function () {
    $this->withoutVite();
    $html = $this->get('/')->getContent();

    expect($html)->toContain('rel="manifest"')->toContain('viewport-fit=cover')->toContain('theme-color');
});

test('the app timezone is Asia/Kuala_Lumpur and the default locale is Bahasa Melayu', function () {
    expect(config('app.timezone'))->toBe('Asia/Kuala_Lumpur')
        ->and(config('app.locale'))->toBe('ms')
        ->and(now()->timezoneName)->toBe('Asia/Kuala_Lumpur');
});

test('a server configured for English still shows Malay text instead of raw keys', function () {
    // Production regression: no APP_LOCALE / APP_FALLBACK_LOCALE set => both resolved to "en".
    app()->setLocale('en');
    config(['app.fallback_locale' => 'en']);

    $this->get('/')->assertInertia(fn ($page) => $page
        ->where('translations.welcome.title', 'Selamat datang ke Mami Bump')
        ->where('translations.app_name', 'Mami Bump'));
});

test('all UI text keys used by Inertia are shared in Malay, with English falling back', function () {
    $user = User::factory()->create();
    Pregnancy::factory()->for($user)->create();

    $this->actingAs($user)->get('/utama')->assertInertia(fn ($p) => $p
        ->where('locale', 'ms')
        ->where('translations.nav.home', 'Utama')
        ->where('translations.nav.weeks', 'Minggu')
        ->where('translations.nav.log', 'Log')
        ->where('translations.nav.tools', 'Alat')
        ->where('translations.nav.profile', 'Profil')
        ->where('translations.emergency.button', 'Kecemasan')
        ->where('translations.disclaimer', 'Maklumat ini bukan pengganti nasihat doktor.'));

    // Switching the user's locale to English uses lang/en and falls back to ms for missing keys.
    $user->update(['locale' => 'en']);
    $this->actingAs($user->fresh())->get('/utama')->assertInertia(fn ($p) => $p
        ->where('locale', 'en')
        ->where('translations.nav.home', 'Home')
        ->where('translations.dashboard.next_appointment', 'Temu janji seterusnya'));
});
