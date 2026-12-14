<?php

namespace App\Models;

use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['shop_id', 'barber_id', 'customer_name', 'service_name', 'starts_at', 'ends_at', 'status'])]
class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use HasFactory;

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(User::class, 'barber_id');
    }

    public function scopeBlocking(Builder $query): Builder
    {
        return $query->whereNotIn('status', ['canceled', 'no_show'])
            ->where(function (Builder $query): void {
                $query->whereNull('payment_status')
                    ->orWhereIn('payment_status', ['submitted', 'approved'])
                    ->orWhere(function (Builder $query): void {
                        $query->whereIn('payment_status', ['awaiting', 'rejected'])
                            ->where('hold_until', '>', now()->utc()->toDateTimeString());
                    });
            });
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }
}
