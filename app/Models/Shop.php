<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ShopFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'slug'])]
class Shop extends Model
{
    /** @use HasFactory<ShopFactory> */
    use HasFactory;

    public const WEEKDAYS = [
        'monday',
        'tuesday',
        'wednesday',
        'thursday',
        'friday',
        'saturday',
        'sunday',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'opening_hours' => 'array',
            'staff_settings' => 'array',
        ];
    }

    /** @return BelongsToMany<User, $this> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'shop_memberships')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function isOpenForBooking(CarbonImmutable $startsAt, CarbonImmutable $endsAt): bool
    {
        if ($this->opening_hours === null) {
            return true;
        }

        $timezone = $this->opening_hours['timezone'];
        $start = $startsAt->setTimezone($timezone);
        $end = $endsAt->setTimezone($timezone);
        $hours = $this->opening_hours['days'][strtolower($start->format('l'))] ?? null;

        if ($hours === null || ! $start->isSameDay($end)) {
            return false;
        }

        return $start->greaterThanOrEqualTo($start->setTimeFromTimeString($hours['opens_at']))
            && $end->lessThanOrEqualTo($start->setTimeFromTimeString($hours['closes_at']));
    }
}