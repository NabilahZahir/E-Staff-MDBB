<?php

namespace App\Models;

use Database\Factories\MedicalCertificateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MedicalCertificate extends Model
{
    /** @use HasFactory<MedicalCertificateFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'mc_date',
        'end_date',
        'total_days',
        'clinic_name',
        'document_path',
        'notes',
        'status',
        'admin_remarks',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'mc_date' => 'date',
            'end_date' => 'date',
            'approved_at' => 'datetime',
            'total_days' => 'integer',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
