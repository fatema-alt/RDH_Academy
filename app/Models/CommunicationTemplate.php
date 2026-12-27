<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommunicationTemplate extends Model
{
    public const EVENTS = [
        'new_enrollment' => 'New Enrollment',
        'payment_success' => 'Successful Payment',
        'payment_failed' => 'Failed Payment',
        'upcoming_class' => 'Upcoming Class Reminder',
        'assignment_deadline' => 'Assignment Deadline',
        'course_completion' => 'Course Completion',
        'certificate_issued' => 'Certificate Issuance',
        'lead_follow_up' => 'Lead Follow-Up',
        'ticket_reply' => 'Support Ticket Reply',
        'custom' => 'Custom Message',
    ];

    protected $fillable = ['name', 'event_key', 'channel', 'subject', 'body', 'variables', 'is_active'];

    protected function casts(): array
    {
        return [
            'variables' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
