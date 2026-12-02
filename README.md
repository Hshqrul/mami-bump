# Mami Bump 🤰

Mobile-first Progressive Web App for pregnant mothers in Malaysia (working name — rename later).
All UI text is **Bahasa Melayu**, timezone **Asia/Kuala_Lumpur**.

**Stack:** Laravel 13 · Inertia.js 2 · React 19 + TypeScript · Tailwind CSS 4 · shadcn/ui-style components (Radix, vaul bottom sheets) · lucide-react · framer-motion · Recharts · MySQL · Laravel Breeze (auth) · `laravel-notification-channels/webpush`.

## Features (MVP)

| Area | What it does |
|---|---|
| Onboarding | 3 steps: LMP *or* doctor's EDD → baby nickname → summary. EDD = LMP + 280 days; week + day, trimester, days left, % progress (`App\Services\PregnancyCalculator`). Medical disclaimer must be acknowledged. |
| Home | Progress ring "Minggu 24 + 3 hari", trimester, countdown, "Sebesar jagung 🌽", next appointment, quick log, kick/contraction shortcuts. |
| Minggu | Swipeable week carousel (weeks 4–42), opens on the current week. |
| Temu janji | Upcoming/past, bottom-sheet add/edit, native date-time picker, mark done, Web Push reminders (`appointments:send-reminders`, scheduled every minute). |
| Log | Big numeric inputs, symptom chips, mood emoji, 7d/30d/all trend charts (weight, BP, sugar). Gentle "Sila rujuk doktor/klinik anda" alerts: BP ≥ 140/90, fasting sugar ≥ 5.1, post-meal ≥ 7.8 mmol/L. No diagnosis. |
| Kiraan sepakan | Big tap button + haptics, target 10, live timer, red flag if < 10 kicks in 2 h. Works offline. |
| Pemasa kontraksi | Start/stop, durations + intervals, live averages, **5-1-1** detection → "go to hospital". Works offline. |
| Tanda bahaya / Kecemasan | Danger-signs page with actions; floating **Kecemasan** button → sheet with `tel:999` and Google Maps "hospital berhampiran". |
| PDPA 2010 | Consent checkbox at registration (timestamp + version stored), notice page, JSON/CSV export, delete account (password + typing `PADAM`). |

## Setup

Requirements: PHP 8.3+, Composer, Node 20+, MySQL 8.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate

# create the database (default name: mami_bump), then:
php artisan migrate --seed          # seeds weekly content (+ a demo user in local env)

# Web Push (VAPID keys are written to .env)
php artisan webpush:vapid

npm run dev                         # or: npm run build
php artisan serve
```

Demo account (local env only): `demo@mamibump.test` / `password`.

> **Windows / Laragon:** if `webpush:vapid` fails with an OpenSSL error, point PHP at an `openssl.cnf`
> first, e.g. `$env:OPENSSL_CONF = 'C:\laragon\bin\apache\<version>\conf\openssl.cnf'` (PowerShell).

### Reminders (scheduler)

Appointment reminders run through Laravel's scheduler. In production add one cron entry:

```
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

Locally: `php artisan schedule:work`.

### PWA

* `public/manifest.webmanifest`, icons in `public/icons/`, service worker `public/sw.js`, offline fallback `public/offline.html`.
* Needs **HTTPS** in production (`localhost` is fine for development). Web Push also needs HTTPS.
* After sign-in the app pre-caches the offline pages (`/utama`, `/alat`, `/alat/sepakan`, `/alat/kontraksi`, `/tanda-bahaya`) and their JS/CSS. Active kick/contraction sessions are stored in `localStorage` and queued for sync (idempotent on a client-generated UUID); the queue flushes when the device is back online.
* On iPhone, push notifications only work after "Add to Home Screen" (iOS 16.4+).
* Cached pages are wiped when the user logs out or deletes the account.

## Tests

```bash
php artisan test
```

Pest feature/unit tests cover the pregnancy calculator (incl. trimester boundaries and the KL timezone), onboarding, weekly content, appointments + reminder command, health alert thresholds, kick/contraction sync, **5-1-1 detection** (boundaries, run resets), **data-access authorization** (users can never read/change another user's data), PDPA export/delete and PWA files. Tests run on in-memory SQLite and don't need compiled assets.

Type-check / build the frontend: `npm run typecheck`, `npm run build`.

## Project map

```
app/Services/PregnancyCalculator.php     EDD, week+day, trimester, progress
app/Services/ContractionAnalyzer.php     5-1-1 rule (mirrored in resources/js/lib/contractions.ts)
app/Services/HealthAlertEvaluator.php    gentle BP/sugar alerts (mirrored in resources/js/lib/health.ts)
app/Services/UserDataExporter.php        PDPA export (JSON / CSV zip)
app/Policies/*                           ownership checks (via pregnancy → user)
app/Http/Requests/*                      Form Requests
config/mami.php                          thresholds (5-1-1, kicks, BP, sugar) – medical-review items
lang/ms, lang/en                         UI strings (shared to React via Inertia; useT())
database/seeders/data/weekly_contents.php  weeks 4–42 content
resources/js/Pages, Components, Layouts  React UI (Components/ui = shadcn-style primitives)
public/sw.js                             offline + push service worker
```

### Partner (husband) sharing

The mother invites her husband from **Profil → Pasangan**: she creates a single-use link (valid 7 days, only its SHA-256 hash is stored),
he registers or logs in (with his own PDPA consent) and accepts. A partner can follow the pregnancy, add/edit/complete appointments
(and delete only the ones he added), see kick/contraction history (read-only), and receives appointment reminders plus urgent Web Push
alerts when a kick red flag or a 5-1-1 pattern is synced. If the mother switches on "Beritahu setiap kali sepakan direkod", the partner also gets a live push for every kick she taps while online (one updating notification), and a summary when a session recorded offline is saved. **Health logs are shared only if the mother switches it on** (then he can
view and add them). The mother can revoke access at any time; a partner can leave. A user who already has their own pregnancy can't
accept an invitation (one context per account). Rules live in `PregnancyPolicy` (`access`, `useHealthLog`, `recordSessions`, `manageSharing`).

### Localization

UI strings live in `lang/{locale}/app.php`; React reads them with `const t = useT(); t('nav.home')`.
`lang/en/app.php` is a starter — missing keys fall back to Malay. To add English: translate the keys,
then set `users.locale = 'en'` (a language switch UI isn't included in the MVP).

### Authorization

Every record hangs off `pregnancy_id → user_id`. Controllers only query through the signed-in user's
active pregnancy, and route-model-bound records (appointments, logs, sessions, pregnancies) are checked
with policies (`Gate::authorize`) → `403` for other people's data.

## ⚠️ Before launch (TODO)

* **Medical review** — weekly content (`database/seeders/data/weekly_contents.php`), danger-sign text
  (`lang/ms/app.php` → `danger`), the 5-1-1 / kick / BP / sugar thresholds (`config/mami.php`) and
  `HealthAlertEvaluator` are marked `TODO(medical-review)`. Have a qualified professional verify them (KKM/WHO).
  The "~1 minute" 5-1-1 duration uses ≥ 45 s on average so it errs on the side of caution.
* **Legal review** of the privacy notice (`lang/ms/app.php` → `privacy`) against PDPA 2010.
* Email verification is not enforced in the MVP (Breeze routes exist); configure mail + `MustVerifyEmail` if needed.
* Production: HTTPS, queue worker for notifications if you move them off sync, `schedule:run` cron, backups of health data.
* No lab/clinical integrations; the app never diagnoses.
