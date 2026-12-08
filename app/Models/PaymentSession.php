<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentSession extends Model
{
    protected $fillable = ['token', 'payload', 'reservation_id', 'expires_at'];

    protected $casts = ['payload' => 'array', 'expires_at' => 'datetime'];

    public function isExpired(): bool
    {
        return ($this->payload['status'] ?? '') !== 'paid' && $this->expires_at->isPast();
    }
}
