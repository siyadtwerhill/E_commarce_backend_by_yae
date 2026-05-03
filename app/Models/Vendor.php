<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vendor extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_SUSPENDED = 'suspended';

    /** Statuses that block vendor portal access (user may still have vendor role if suspended). */
    public const BLOCKED_STATUSES = [
        self::STATUS_REJECTED,
        self::STATUS_SUSPENDED,
    ];

    public function isBlockedFromPortal(): bool
    {
        return in_array($this->status, self::BLOCKED_STATUSES, true);
    }

    protected $fillable = [
        'user_id',
        'business_name',
        'phone',
        'status'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
