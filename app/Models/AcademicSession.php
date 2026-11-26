<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/** An academic year, e.g. "2026–27". Class sets belong to one. Exactly one is current. */
class AcademicSession extends Model
{
    use BelongsToShop;

    /** Most Pakistani schools start the year in April. */
    public const DEFAULT_START_MONTH = 4;

    protected $fillable = ['shop_id', 'name', 'starts_on', 'ends_on', 'is_current'];

    protected $attributes = ['is_current' => false];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'is_current' => 'boolean'];
    }

    public function classSets(): HasMany
    {
        return $this->hasMany(ClassSet::class);
    }

    public function scopeNewestFirst(Builder $query): void
    {
        $query->orderByDesc('starts_on')->orderByDesc('name');
    }

    public static function current(): ?self
    {
        return self::query()->where('is_current', true)->first()
            ?? self::query()->newestFirst()->first();
    }

    /** Makes this the current session (and no other). */
    public function makeCurrent(): void
    {
        self::query()->whereKeyNot($this->id)->where('is_current', true)->update(['is_current' => false]);
        $this->forceFill(['is_current' => true])->save();
    }

    /**
     * The session a date falls in, as name and dates: 2026-11-26 → "2026–27"
     * (1 Apr 2026 – 31 Mar 2027).
     *
     * @return array{name: string, starts_on: string, ends_on: string}
     */
    public static function suggestFor(Carbon $date): array
    {
        $startYear = $date->month >= self::DEFAULT_START_MONTH ? $date->year : $date->year - 1;
        $start = Carbon::create($startYear, self::DEFAULT_START_MONTH, 1);

        return [
            'name' => $startYear.'–'.substr((string) ($startYear + 1), -2),
            'starts_on' => $start->toDateString(),
            'ends_on' => $start->copy()->addYear()->subDay()->toDateString(),
        ];
    }
}
