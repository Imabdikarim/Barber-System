<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['shop_id', 'email', 'token_hash', 'expires_at', 'accepted_at'])]
#[Hidden(['token_hash'])]
class ShopOwnerInvitation extends Model
{
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function status(): string
    {
        return match (true) {
            $this->accepted_at !== null => 'Accepted',
            $this->expires_at->isPast() => 'Expired',
            default => 'Pending',
        };
    }
}