<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CrmLead extends Model
{
    public const STAGES = [
        'new' => 'New',
        'contacted' => 'Contacted',
        'interested' => 'Interested',
        'follow_up' => 'Follow-up',
        'admission_pending' => 'Admission Pending',
        'converted' => 'Converted',
        'lost' => 'Lost',
    ];

    protected $fillable = [
        'name', 'email', 'phone', 'whatsapp', 'course_id', 'source',
        'source_type', 'source_id', 'assigned_to', 'status', 'lost_reason',
        'next_follow_up_at', 'notes', 'converted_user_id',
        'converted_enrollment_id', 'converted_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'next_follow_up_at' => 'datetime',
            'converted_at' => 'datetime',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function assignedOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function convertedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'converted_user_id');
    }

    public function convertedEnrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class, 'converted_enrollment_id');
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(CrmFollowUp::class)->latest('scheduled_at');
    }

    public function admission(): HasOne
    {
        return $this->hasOne(Admission::class, 'crm_lead_id');
    }

    public function isOverdueFollowUp(): bool
    {
        return $this->next_follow_up_at !== null
            && $this->next_follow_up_at->isPast()
            && !in_array($this->status, ['converted', 'lost'], true);
    }
}
