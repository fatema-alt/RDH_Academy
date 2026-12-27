<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission('courses.view|courses.manage');
    }

    public function view(User $user, Course $course): bool
    {
        if (!$user->hasAnyPermission('courses.view|courses.update|courses.manage')) {
            return false;
        }

        return $this->ownsOrUnrestricted($user, $course);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyPermission('courses.create|courses.manage');
    }

    public function update(User $user, Course $course): bool
    {
        if (!$user->hasAnyPermission('courses.update|courses.manage')) {
            return false;
        }

        return $this->ownsOrUnrestricted($user, $course);
    }

    public function delete(User $user, Course $course): bool
    {
        if (!$user->hasAnyPermission('courses.delete|courses.manage')) {
            return false;
        }

        return $this->ownsOrUnrestricted($user, $course);
    }

    protected function ownsOrUnrestricted(User $user, Course $course): bool
    {
        if (!$user->isScopedTrainer()) {
            return true;
        }

        $course->loadMissing('instructor');

        return $course->instructor?->user_id === $user->id;
    }
}
