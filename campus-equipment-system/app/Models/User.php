<?php

namespace App\Models;

use App\Patterns\Observer\HasUserObservers;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasUserObservers;

    protected $table = 'users';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'account_status',
        'student_staff_id',
        'phone',
    ];

    public function isActive(): bool
    {
        return $this->account_status === 'active';
    }

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'locked_until' => 'datetime',
            'failed_login_attempts' => 'integer',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isStaff(): bool
    {
        return $this->role === 'staff';
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    public function canManageUsers(): bool
    {
        return in_array($this->role, ['admin', 'staff'], true);
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (empty($user->student_staff_id)) {
                $user->student_staff_id = static::generateRoleBasedId($user->role ?? 'student');
            } else {
                $user->student_staff_id = strtoupper(trim($user->student_staff_id));
            }
        });
    }

    public static function generateRoleBasedId(string $role): string
    {
        $prefix = match ($role) {
            'admin' => 'ADM',
            'staff' => 'STF',
            default => 'STU',
        };

        $year = now()->format('Y');

        do {
            $nextNumber = (static::max('id') ?? 0) + random_int(1, 99);
            $candidate = sprintf('%s-%s-%04d', $prefix, $year, $nextNumber);
        } while (static::where('student_staff_id', $candidate)->exists());

        return $candidate;
    }

    public const PHONE_REGEX = '/^01(?:[15]-\d{4} \d{4}|[02-46-9]-\d{3} \d{4})$/';

    public static function formatMalaysianPhone(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);

        if (preg_match('/^01[15]\d{8}$/', $digits)) {
            return substr($digits, 0, 3) . '-' . substr($digits, 3, 4) . ' ' . substr($digits, 7, 4);
        }

        if (preg_match('/^01[02-46-9]\d{7}$/', $digits)) {
            return substr($digits, 0, 3) . '-' . substr($digits, 3, 3) . ' ' . substr($digits, 6, 4);
        }

        return trim($phone);
    }

    // Borrowing relationships
    public function submittedBorrowingRequests()
    {
        return $this->hasMany(BorrowingRequest::class, 'user_id');
    }

    public function approvedBorrowingRequests()
    {
        return $this->hasMany(BorrowingRequest::class, 'approved_by');
    }

    public function issuedBorrowingItems()
    {
        return $this->hasMany(BorrowingItem::class, 'issued_by');
    }

    public function receivedBorrowingItems()
    {
        return $this->hasMany(BorrowingItem::class, 'received_by');
    }

    // Notification relationship
    public function notifications()
    {
        return $this->hasMany(Notification::class, 'user_id');
    }

    // Damage and violation relationships
    public function reportedDamageReports()
    {
        return $this->hasMany(DamageReport::class, 'reported_by');
    }

    public function assessedDamageReports()
    {
        return $this->hasMany(DamageReport::class, 'assessed_by');
    }

    public function violationRecords()
    {
        return $this->hasMany(ViolationRecord::class, 'user_id');
    }

    // Inventory relationship
    public function inventoryMovements()
    {
        return $this->hasMany(InventoryMovement::class, 'moved_by');
    }

    // Maintenance relationships
    public function requestedMaintenanceRecords()
    {
        return $this->hasMany(MaintenanceRecord::class, 'requested_by');
    }

    public function assignedMaintenanceRecords()
    {
        return $this->hasMany(MaintenanceRecord::class, 'assigned_to');
    }

    public function maintenanceSchedules()
    {
        return $this->hasMany(MaintenanceSchedule::class, 'created_by');
    }

    public function repairRecords()
    {
        return $this->hasMany(RepairRecord::class, 'performed_by');
    }

    // Feedback relationship
    public function feedback()
    {
        return $this->hasMany(Feedback::class, 'user_id');
    }

    // Support ticket relationships
    public function createdTickets()
    {
        return $this->hasMany(Ticket::class, 'user_id');
    }

    public function assignedTickets()
    {
        return $this->hasMany(Ticket::class, 'assigned_to');
    }

    public function ticketReplies()
    {
        return $this->hasMany(TicketReply::class, 'user_id');
    }

    public function ticketAttachments()
    {
        return $this->hasMany(TicketAttachment::class, 'uploaded_by');
    }

    // ===== Module 4 (Lai Chee Kit) =====
    // Support tickets submitted by this user (same rows as createdTickets())
    public function tickets()
    {
        return $this->hasMany(Ticket::class, 'user_id');
    }

    // Bell notifications of this user for Module 4, newest first
    public function ticketNotifications()
    {
        return $this->hasMany(Notification::class, 'user_id')->latest();
    }

    // Module 4: tickets, replies and photos still point at this user (their foreign keys have no ON DELETE rule),
    // so the account cannot be deleted while any of them exist
    public function hasTicketHistory(): bool
    {
        return $this->tickets()->exists() || $this->ticketReplies()->exists() || $this->ticketAttachments()->exists();
    }

    // Admin = Inventory Officer

    public const MAX_FAILED_ATTEMPTS = 5;
    public const LOCK_MINUTES = 15;

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function registerFailedLogin(): void
    {
        $this->increment('failed_login_attempts');

        if ($this->failed_login_attempts >= self::MAX_FAILED_ATTEMPTS) {
            $this->forceFill([
                'locked_until' => now()->addMinutes(self::LOCK_MINUTES),
                'failed_login_attempts' => 0,
            ])->save();
        }
    }

    public function clearFailedLogins(): void
    {
        $this->failed_login_attempts = 0;
        $this->locked_until = null;
        $this->save();
    }

    // Equipment status history
    public function equipmentStatusHistories()
    {
        return $this->hasMany(EquipmentStatusHistory::class, 'changed_by');
    }
}
