<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'phone',
        'whatsapp',
        'password',
        'avatar',
        'bio',
        'job_title',
        'admin_notes',
        'status',
        'max_concurrent_sessions',
        'email_verified_at',
        'phone_verified_at',
        'last_login_at',
        'email_opt_in',
        'sms_opt_in',
        'whatsapp_opt_in',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function hasRole(string|array $roles): bool
    {
        $roles = (array) $roles;
        return $this->roles()->whereIn('slug', $roles)->exists();
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if ($this->hasRole('super-admin')) {
            return true;
        }

        $heldSlugs = $this->allPermissionSlugs();
        if (in_array($permissionSlug, $heldSlugs, true)) {
            return true;
        }

        // Backward-compatible legacy umbrella -> granular resolution
        $umbrellaMap = config('rbac.umbrella_map', []);
        foreach ($heldSlugs as $held) {
            if (isset($umbrellaMap[$held]) && in_array($permissionSlug, $umbrellaMap[$held], true)) {
                return true;
            }
        }

        return false;
    }

    public function hasAnyPermission(string|array $permissions): bool
    {
        $slugs = is_string($permissions) ? explode('|', $permissions) : $permissions;
        foreach ($slugs as $slug) {
            $slug = trim((string) $slug);
            if ($slug !== '' && $this->hasPermission($slug)) {
                return true;
            }
        }

        return false;
    }

    public function allPermissionSlugs(): array
    {
        return $this->roles()
            ->with('permissions:id,slug')
            ->get()
            ->flatMap(fn (Role $role) => $role->permissions->pluck('slug'))
            ->unique()
            ->values()
            ->all();
    }

    public function isStaff(): bool
    {
        if ($this->roles()->where('is_staff', true)->exists()) {
            return true;
        }

        return $this->hasRole(['super-admin', 'course-manager', 'instructor', 'support-staff']);
    }

    public function isScopedTrainer(): bool
    {
        if (!$this->hasRole(['instructor', 'trainer'])) {
            return false;
        }

        return !$this->hasRole(['super-admin', 'academy-manager', 'course-manager', 'academic-coordinator']);
    }

    public function isScopedAdmissionOfficer(): bool
    {
        if (!$this->hasRole('admission-officer')) {
            return false;
        }

        return !$this->hasRole(['super-admin', 'academy-manager', 'marketing-manager', 'support-staff']);
    }

    public function instructorProfile(): HasOne
    {
        return $this->hasOne(Instructor::class);
    }

    public function assignedCourseIds(): array
    {
        return Course::whereHas('instructor', fn ($q) => $q->where('user_id', $this->id))
            ->pluck('id')
            ->all();
    }

    public function deviceSessions(): HasMany
    {
        return $this->hasMany(DeviceSession::class);
    }

    public function registeredDevices(): HasMany
    {
        return $this->hasMany(RegisteredDevice::class);
    }

    public function activePlaybackSessions(): HasMany
    {
        return $this->hasMany(ActivePlaybackSession::class);
    }

    public function ipChangeLogs(): HasMany
    {
        return $this->hasMany(IpChangeLog::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function userNotifications(): HasMany
    {
        return $this->hasMany(UserNotification::class);
    }

    public function lessonProgress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function assignmentSubmissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    public function examAttempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function practicalAssessments(): HasMany
    {
        return $this->hasMany(PracticalAssessment::class);
    }

    public function kitDistributions(): HasMany
    {
        return $this->hasMany(TrainingKitDistribution::class);
    }

    public function maskedEmail(): string
    {
        $parts = explode('@', $this->email);
        if (count($parts) !== 2) {
            return '***';
        }
        $name = $parts[0];
        $visible = substr($name, 0, min(2, strlen($name)));
        return $visible . str_repeat('*', max(3, strlen($name) - 2)) . '@' . $parts[1];
    }
}
