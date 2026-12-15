<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class User extends Authenticatable // implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'must_change_password',
        'staff_id',
        'department',
        'unit_id',
        'designation',
        'phone',
        'profile_photo_path',
        'address',
        'leave_balance',
        'notifications_enabled',
        'dark_mode',
        'locale',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'leave_balance' => 'integer',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'notifications_enabled' => 'boolean',
            'dark_mode' => 'boolean',
        ];
    }

    /**
     * Determine whether the user accepts optional system notifications.
     */
    public function wantsSystemNotifications(): bool
    {
        return $this->notifications_enabled ?? true;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isStaff(): bool
    {
        return $this->role === 'staff' || empty($this->role);
    }

    public function isKetuaUnit(): bool
    {
        return Unit::where('head_of_unit_id', $this->id)->exists();
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function managedUnit(): HasOne
    {
        return $this->hasOne(Unit::class, 'head_of_unit_id');
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function leaveBalances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class);
    }

    public function getLeaveBalanceForType(LeaveType|int|string $leaveType, ?int $year = null): ?LeaveBalance
    {
        $year ??= (int) date('Y');
        $query = $this->leaveBalances()->where('year', $year);

        if ($leaveType instanceof LeaveType) {
            $query->where('leave_type_id', $leaveType->id);
        } elseif (is_numeric($leaveType)) {
            $query->where('leave_type_id', (int) $leaveType);
        } else {
            $query->whereHas('leaveType', function ($q) use ($leaveType) {
                $q->where('name', $leaveType)->orWhere('code', $leaveType);
            });
        }

        return $query->first();
    }

    public function getAvailableDaysForType(LeaveType|int|string $leaveType, ?int $year = null): int
    {
        $balance = $this->getLeaveBalanceForType($leaveType, $year);

        if ($balance) {
            return $balance->remaining;
        }

        // Fallback to user's leave_balance if no balance record exists yet
        return $this->leave_balance ?? 25;
    }

    public function medicalCertificates(): HasMany
    {
        return $this->hasMany(MedicalCertificate::class);
    }

    public function facilityBookings(): HasMany
    {
        return $this->hasMany(FacilityBooking::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    public function officeRequests(): HasMany
    {
        return $this->hasMany(OfficeRequest::class);
    }

    public function aiConversations(): HasMany
    {
        return $this->hasMany(AiConversation::class);
    }

    /**
     * Get the public URL for the user's profile photo, if uploaded.
     */
    public function getProfilePhotoUrlAttribute(): ?string
    {
        if (! $this->profile_photo_path) {
            return null;
        }

        $version = $this->updated_at ? '?v='.$this->updated_at->timestamp : '';

        return Storage::disk('public')->url($this->profile_photo_path).$version;
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->map(fn (string $name) => Str::of($name)->substr(0, 1))
            ->implode('');
    }
}
