<?php

namespace App\Policies;

use App\Models\Enrollment;
use App\Models\User;

class EnrollmentPolicy
{
    public function view(User $user, Enrollment $enrollment): bool
    {
        if (!$user->hasAnyPermission('students.view|students.update|students.manage')) {
            return false;
        }

        return $this->ownsOrUnrestricted($user, $enrollment);
    }

    public function update(User $user, Enrollment $enrollment): bool
    {
        if (!$user->hasAnyPermission('students.update|students.manage')) {
            return false;
        }

        return $this->ownsOrUnrestricted($user, $enrollment);
    }

    protected function ownsOrUnrestricted(User $user, Enrollment $enrollment): bool
    {
        if (!$user->isScopedTrainer()) {
            return true;
        }

        $enrollment->loadMissing('course.instructor');

        return $enrollment->course?->instructor?->user_id === $user->id;
    }
}
