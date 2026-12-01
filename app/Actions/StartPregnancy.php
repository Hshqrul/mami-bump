<?php

namespace App\Actions;

use App\Models\Pregnancy;
use App\Models\User;
use App\Services\PregnancyCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class StartPregnancy
{
    /**
     * Create the user's active pregnancy from either an LMP date or a doctor-given EDD.
     * Any previously active pregnancy is closed so only one is ever active.
     */
    public function handle(User $user, string $source, string $date, ?string $nickname = null): Pregnancy
    {
        return DB::transaction(function () use ($user, $source, $date, $nickname) {
            $user->pregnancies()->active()->update(['status' => Pregnancy::STATUS_ENDED]);

            [$lmp, $edd] = $this->datesFor($source, $date);

            return $user->pregnancies()->create([
                'lmp_date' => $lmp->toDateString(),
                'edd_date' => $edd->toDateString(),
                'edd_source' => $source === 'doctor' ? 'doctor' : 'lmp',
                'baby_nickname' => filled($nickname) ? trim($nickname) : null,
                'status' => Pregnancy::STATUS_ACTIVE,
            ]);
        });
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} [lmp, edd] */
    public function datesFor(string $source, string $date): array
    {
        $date = CarbonImmutable::parse($date, config('app.timezone'))->startOfDay();

        return $source === 'doctor'
            ? [PregnancyCalculator::lmpFromEdd($date), $date]
            : [$date, PregnancyCalculator::eddFromLmp($date)];
    }
}
