<?php

namespace App\Models;

use Database\Factories\FacilityBookingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FacilityBooking extends Model
{
    /** @use HasFactory<FacilityBookingFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'facility_id',
        'booking_date',
        'start_time',
        'end_time',
        'purpose',
        'attendees_count',
        'status',
        'admin_remarks',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'attendees_count' => 'integer',
            'approved_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function facility()
    {
        return $this->belongsTo(Facility::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
