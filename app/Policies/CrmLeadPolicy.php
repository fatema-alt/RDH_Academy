<?php

namespace App\Policies;

use App\Models\CrmLead;
use App\Models\User;

class CrmLeadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission('crm.leads.view|orders.manage|content.manage');
    }

    public function view(User $user, CrmLead $lead): bool
    {
        if (!$this->viewAny($user)) {
            return false;
        }

        return $this->ownsOrManager($user, $lead);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyPermission('crm.leads.create|crm.leads.update|orders.manage');
    }

    public function update(User $user, CrmLead $lead): bool
    {
        if (!$user->hasAnyPermission('crm.leads.update|orders.manage|content.manage')) {
            return false;
        }

        return $this->ownsOrManager($user, $lead);
    }

    public function assign(User $user): bool
    {
        return $user->hasAnyPermission('crm.leads.assign|orders.manage');
    }

    public function delete(User $user, CrmLead $lead): bool
    {
        return $user->hasAnyPermission('crm.leads.delete|orders.manage');
    }

    protected function ownsOrManager(User $user, CrmLead $lead): bool
    {
        if (!$user->isScopedAdmissionOfficer()) {
            return true;
        }

        return $lead->assigned_to === $user->id;
    }
}
