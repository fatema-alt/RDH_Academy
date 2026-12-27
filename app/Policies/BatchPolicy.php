<?php

namespace App\Policies;

use App\Models\Batch;
use App\Models\User;

class BatchPolicy
{
    public function view(User $user, Batch $batch): bool
    {
        if (!$user->hasAnyPermission('batches.view|batches.update|batches.manage')) {
            return false;
        }

        return $this->ownsOrUnrestricted($user, $batch);
    }

    public function update(User $user, Batch $batch): bool
    {
        if (!$user->hasAnyPermission('batches.update|batches.manage')) {
            return false;
        }

        return $this->ownsOrUnrestricted($user, $batch);
    }

    public function delete(User $user, Batch $batch): bool
    {
        if (!$user->hasAnyPermission('batches.delete|batches.manage')) {
            return false;
        }

        return $this->ownsOrUnrestricted($user, $batch);
    }

    protected function ownsOrUnrestricted(User $user, Batch $batch): bool
    {
        if (!$user->isScopedTrainer()) {
            return true;
        }

        $batch->loadMissing('course.instructor');

        return $batch->course?->instructor?->user_id === $user->id;
    }
}
