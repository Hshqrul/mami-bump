<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['pregnancy_id', 'client_uuid', 'started_at', 'ended_at', 'kick_count', 'kick_timestamps'])]
class KickSession extends Model
{
    use HasFactory;

    public const OUTCOME_TARGET_REACHED = 'target_reached';

    public const OUTCOME_RED_FLAG = 'red_flag';

    public const OUTCOME_INCOMPLETE = 'incomplete';

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'kick_count' => 'integer',
            'kick_timestamps' => 'array',
        ];
    }

    public function pregnancy(): BelongsTo
    {
        return $this->belongsTo(Pregnancy::class);
    }

    public function durationSeconds(): ?int
    {
        return $this->ended_at ? (int) $this->started_at->diffInSeconds($this->ended_at, true) : null;
    }

    /**
     * target_reached – counted >= target kicks (within the window)
     * red_flag       – the session lasted the full window (2h) with fewer than target kicks
     * incomplete     – stopped early with fewer kicks (no conclusion)
     *
     * Reduced movement is a reason to call the clinic/hospital – never a diagnosis.
     */
    public function outcome(): string
    {
        $target = (int) config('mami.kicks.target');
        $windowSeconds = (int) config('mami.kicks.window_minutes') * 60;

        if ($this->kick_count >= $target) {
            return self::OUTCOME_TARGET_REACHED;
        }

        return ($this->durationSeconds() ?? 0) >= $windowSeconds
            ? self::OUTCOME_RED_FLAG
            : self::OUTCOME_INCOMPLETE;
    }
}
