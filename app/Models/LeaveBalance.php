<?php

namespace App\Models;

use Database\Factories\LeaveBalanceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveBalance extends Model
{
    /** @use HasFactory<LeaveBalanceFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'leave_type_id',
        'year',
        'entitlement',
        'brought_forward',
        'used',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'entitlement' => 'integer',
            'brought_forward' => 'integer',
            'used' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    /**
     * Get the remaining balance: (entitlement + brought_forward - used)
     */
    public function getRemainingAttribute(): int
    {
        return max(0, ($this->entitlement + $this->brought_forward) - $this->used);
    }
}
