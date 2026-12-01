<?php

namespace App\Services;

use App\Models\User;
use ZipArchive;

/**
 * PDPA 2010 data access: everything we hold about one user, and only that user.
 */
class UserDataExporter
{
    /** @return array<string, mixed> */
    public function toArray(User $user): array
    {
        $pregnancies = $user->pregnancies()
            ->with(['appointments', 'healthLogs', 'kickSessions', 'contractionSessions.contractions', 'shares.partner'])
            ->orderBy('id')
            ->get();

        return [
            'exported_at' => now()->toIso8601String(),
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'locale' => $user->locale,
                'consented_at' => $user->consented_at?->toIso8601String(),
                'consent_version' => $user->consent_version,
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            // Pregnancies other people shared with me (their health data is not part of my export).
            'partner_access' => $user->partnerShares()->with('pregnancy.user:id,name')->get()->map(fn ($s) => [
                'owner_name' => $s->pregnancy?->user?->name, 'status' => $s->status,
                'can_view_health' => $s->can_view_health, 'accepted_at' => $s->accepted_at?->toIso8601String(),
            ])->values(),
            'pregnancies' => $pregnancies->map(fn ($p) => [
                'id' => $p->id,
                'lmp_date' => $p->lmp_date->toDateString(),
                'edd_date' => $p->edd_date->toDateString(),
                'edd_source' => $p->edd_source,
                'baby_nickname' => $p->baby_nickname,
                'status' => $p->status,
                // Who I have shared this pregnancy with (PDPA transparency).
                'partners' => $p->shares->map(fn ($s) => [
                    'label' => $s->label, 'status' => $s->status, 'partner_name' => $s->partner?->name,
                    'can_view_health' => $s->can_view_health, 'notify_kick_sessions' => $s->notify_kick_sessions,
                    'accepted_at' => $s->accepted_at?->toIso8601String(),
                ])->values(),
                'appointments' => $p->appointments->map(fn ($a) => [
                    'title' => $a->title, 'type' => $a->type, 'location' => $a->location,
                    'datetime' => $a->datetime->toIso8601String(), 'notes' => $a->notes,
                    'reminder_minutes_before' => $a->reminder_minutes_before,
                    'completed_at' => $a->completed_at?->toIso8601String(),
                ])->values(),
                'health_logs' => $p->healthLogs->map(fn ($l) => [
                    'logged_at' => $l->logged_at->toIso8601String(), 'weight_kg' => $l->weight_kg,
                    'systolic' => $l->systolic, 'diastolic' => $l->diastolic,
                    'blood_sugar_mmol' => $l->blood_sugar_mmol, 'sugar_context' => $l->sugar_context,
                    'symptoms' => $l->symptoms ?? [], 'mood' => $l->mood, 'notes' => $l->notes,
                ])->values(),
                'kick_sessions' => $p->kickSessions->map(fn ($k) => [
                    'started_at' => $k->started_at->toIso8601String(), 'ended_at' => $k->ended_at?->toIso8601String(),
                    'kick_count' => $k->kick_count, 'kick_timestamps' => $k->kick_timestamps ?? [],
                ])->values(),
                'contraction_sessions' => $p->contractionSessions->map(fn ($c) => [
                    'started_at' => $c->started_at->toIso8601String(), 'ended_at' => $c->ended_at?->toIso8601String(),
                    'contractions' => $c->contractions->map(fn ($x) => [
                        'started_at' => $x->started_at->toIso8601String(), 'ended_at' => $x->ended_at?->toIso8601String(),
                    ])->values(),
                ])->values(),
            ])->values(),
        ];
    }

    /**
     * One CSV file per dataset, zipped. Returns the path of a temp file the caller must delete.
     *
     * @return string path to the .zip
     */
    public function toCsvZip(User $user): string
    {
        $data = $this->toArray($user);
        $files = [
            'profil.csv' => [['name', 'email', 'locale', 'consented_at', 'consent_version', 'created_at'], [$data['user']]],
            'kehamilan.csv' => [['pregnancy_id', 'lmp_date', 'edd_date', 'edd_source', 'baby_nickname', 'status'], []],
            'temujanji.csv' => [['pregnancy_id', 'title', 'type', 'location', 'datetime', 'notes', 'reminder_minutes_before', 'completed_at'], []],
            'log_kesihatan.csv' => [['pregnancy_id', 'logged_at', 'weight_kg', 'systolic', 'diastolic', 'blood_sugar_mmol', 'sugar_context', 'symptoms', 'mood', 'notes'], []],
            'sepakan.csv' => [['pregnancy_id', 'started_at', 'ended_at', 'kick_count', 'kick_timestamps'], []],
            'kontraksi.csv' => [['pregnancy_id', 'session_started_at', 'started_at', 'ended_at'], []],
        ];

        foreach ($data['pregnancies'] as $p) {
            $pid = $p['id'];
            $files['kehamilan.csv'][1][] = ['pregnancy_id' => $pid] + collect($p)->only(['lmp_date', 'edd_date', 'edd_source', 'baby_nickname', 'status'])->all();
            foreach ($p['appointments'] as $a) {
                $files['temujanji.csv'][1][] = ['pregnancy_id' => $pid] + $a;
            }
            foreach ($p['health_logs'] as $l) {
                $files['log_kesihatan.csv'][1][] = ['pregnancy_id' => $pid] + array_merge($l, ['symptoms' => implode('|', $l['symptoms'])]);
            }
            foreach ($p['kick_sessions'] as $k) {
                $files['sepakan.csv'][1][] = ['pregnancy_id' => $pid] + array_merge($k, ['kick_timestamps' => implode('|', $k['kick_timestamps'])]);
            }
            foreach ($p['contraction_sessions'] as $s) {
                foreach ($s['contractions'] as $c) {
                    $files['kontraksi.csv'][1][] = ['pregnancy_id' => $pid, 'session_started_at' => $s['started_at']] + $c;
                }
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'mami').'.zip';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        foreach ($files as $name => [$headers, $rows]) {
            $zip->addFromString($name, $this->csv($headers, $rows));
        }
        $zip->close();

        return $path;
    }

    /**
     * @param  list<string>  $headers
     * @param  list<array<string, mixed>>  $rows
     */
    private function csv(array $headers, array $rows): string
    {
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel opens Malay text correctly
        fputcsv($out, $headers, ',', '"', '\\');
        foreach ($rows as $row) {
            // Guard against spreadsheet formula injection in free-text cells.
            fputcsv($out, array_map(function ($h) use ($row) {
                $v = $row[$h] ?? '';

                return is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;
            }, $headers), ',', '"', '\\');
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return $csv;
    }
}
