<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

#[Fillable(['pregnancy_id', 'created_by', 'title', 'type', 'location', 'datetime', 'notes', 'reminder_minutes_before', 'reminder_sent_at', 'completed_at'])]
class Appointment extends Model
{
    use HasFactory;

    public const TYPES = ['klinik_kesihatan', 'o&g', 'scan', 'ujian_darah', 'mgtt', 'lain'];

    /** Allowed reminder offsets (minutes before). null = no reminder. */
    public const REMINDER_OPTIONS = [15, 30, 60, 120, 1440, 2880];

    protected function casts(): array
    {
        return [
            'datetime' => 'datetime',
            'completed_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'reminder_minutes_before' => 'integer',
        ];
    }

    public function pregnancy(): BelongsTo
    {
        return $this->belongsTo(Pregnancy::class);
    }

    /** Who added it (null = the mother). */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->whereNull('completed_at')->where('datetime', '>=', now()->startOfDay());
    }

    public function scopePast(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->whereNotNull('completed_at')->orWhere('datetime', '<', now()->startOfDay()));
    }

    /** When the reminder should fire, or null if none. */
    public function remindAt(): ?Carbon
    {
        return $this->reminder_minutes_before === null
            ? null
            : $this->datetime->copy()->subMinutes($this->reminder_minutes_before);
    }
}
