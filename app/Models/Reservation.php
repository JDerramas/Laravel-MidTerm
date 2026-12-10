<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    /** Keep buyer network identifiers out of public reservation JSON by default. */
    protected $hidden = ['ip_address'];

    protected $appends = ['payment_reference_label'];

    // List of fillable attributes for student reservations
    protected $fillable = [
        'ref_code',       // Unique reference claim code (e.g. ICS-2026-X941K)
        'student_name',   // Full student name
        'student_id',     // Student ID number (e.g. 2024-10822-AIS)
        'ip_address',     // Buyer IP captured at checkout (admin audit only)
        'department',     // Academic department / program
        'year_level',     // College year level
        'contact',        // Mobile contact number
        'pickup_date',    // Scheduled pickup date
        'pickup_slot',    // Scheduled pickup time window
        'items',          // JSON list of reserved items (size, qty, price)
        'total_amount',   // Total order payment amount
        'status',         // Reservation status: Pending, Ready for Pickup, Claimed, Cancelled
        'claimed_at',     // Date and time order was physically claimed / released
        'claimed_by',     // Admin / releasing officer who marked as claimed
        'payment_method', // Cash on Pickup, GCash Online, Maya Online, Debit/Credit Card
        'payment_status', // Unpaid, Pending Verification, Verified
        'payment_reference', // Online payment transaction reference number
        'payment_provider',
        'wallet_reference',
        'receipt_image',  // Uploaded payment receipt screenshot
        'notes',          // Additional instructions or student remarks
    ];

    // Automatic data type casting
    protected $casts = [
        'items' => 'array',
        'total_amount' => 'float',
        'claimed_at' => 'datetime',
    ];

    protected function ipAddress(): Attribute
    {
        $publicIp = static fn (?string $ip) => filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) ?: null;

        return Attribute::make(get: $publicIp, set: $publicIp);
    }

    protected function paymentReferenceLabel(): Attribute
    {
        return Attribute::get(function () {
            if (filled($this->wallet_reference)) {
                return $this->payment_method === 'Maya Online' ? 'Maya Ref' : 'GCash Ref';
            }

            $provider = $this->payment_provider;
            if (!$provider && in_array($this->payment_status, ['Verified', 'Test Payment'], true)) {
                if (str_starts_with(strtolower($this->payment_reference ?? ''), 'pay_')) {
                    $provider = 'paymongo';
                } elseif ($this->payment_status === 'Test Payment') {
                    $provider = 'sandbox';
                }
            }

            return match ($provider) {
                'paymongo' => 'PayMongo Payment ID',
                'sandbox' => 'Demo Reference',
                default => match ($this->payment_method) {
                    'GCash Online' => 'GCash Ref',
                    'Maya Online' => 'Maya Ref',
                    'Debit/Credit Card' => 'Card Payment Ref',
                    default => 'Payment Reference',
                },
            };
        });
    }

    public function supportTickets()
    {
        return $this->hasMany(SupportTicket::class, 'reservation_ref', 'ref_code');
    }

    public function activeTicket()
    {
        return $this->hasOne(SupportTicket::class, 'reservation_ref', 'ref_code')
            ->whereIn('status', ['Open', 'In Progress']);
    }
}
