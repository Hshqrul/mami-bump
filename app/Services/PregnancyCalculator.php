<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Pregnancy date maths based on Naegele's rule (EDD = LMP + 280 days).
 *
 * All calculations are done on whole calendar days in the application
 * timezone (Asia/Kuala_Lumpur) so a "day" never flips at UTC midnight.
 */
final class PregnancyCalculator
{
    public static function totalDays(): int
    {
        return (int) config('mami.pregnancy_days', 280);
    }

    public static function eddFromLmp(CarbonInterface|string $lmp): CarbonImmutable
    {
        return self::day($lmp)->addDays(self::totalDays());
    }

    public static function lmpFromEdd(CarbonInterface|string $edd): CarbonImmutable
    {
        return self::day($edd)->subDays(self::totalDays());
    }

    /**
     * @return array{
     *   lmp_date: string, edd_date: string, gestational_days: int,
     *   weeks: int, days: int, trimester: int, days_left: int,
     *   overdue_days: int, progress: float, content_week: int, is_term: bool
     * }
     */
    public function summarize(
        CarbonInterface|string $lmp,
        CarbonInterface|string|null $today = null,
    ): array {
        $lmp = self::day($lmp);
        $today = self::day($today ?? now());
        $edd = self::eddFromLmp($lmp);

        $total = self::totalDays();
        $gestationalDays = max(0, (int) $lmp->diffInDays($today, false));
        $daysToEdd = (int) $today->diffInDays($edd, false);

        $weeks = intdiv($gestationalDays, 7);
        $days = $gestationalDays % 7;

        return [
            'lmp_date' => $lmp->toDateString(),
            'edd_date' => $edd->toDateString(),
            'gestational_days' => $gestationalDays,
            'weeks' => $weeks,
            'days' => $days,
            'trimester' => self::trimesterForWeek($weeks),
            'days_left' => max(0, $daysToEdd),
            'overdue_days' => max(0, -$daysToEdd),
            'progress' => round(min(100, $gestationalDays / $total * 100), 1),
            // Week whose content is shown by default (content exists for weeks 4–42).
            'content_week' => max(4, min(42, $weeks)),
            'is_term' => $weeks >= 37,
        ];
    }

    /** 1st: weeks 0–13, 2nd: 14–27, 3rd: 28+ */
    public static function trimesterForWeek(int $completedWeeks): int
    {
        return match (true) {
            $completedWeeks < 14 => 1,
            $completedWeeks < 28 => 2,
            default => 3,
        };
    }

    private static function day(CarbonInterface|string $date): CarbonImmutable
    {
        $date = $date instanceof CarbonInterface
            ? CarbonImmutable::instance($date)
            : CarbonImmutable::parse($date, config('app.timezone'));

        return $date->setTimezone(config('app.timezone'))->startOfDay();
    }
}
