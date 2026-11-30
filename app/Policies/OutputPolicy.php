<?php

namespace App\Policies;

use App\Models\Output;
use App\Models\User;

class OutputPolicy
{
    public function view(User $user, Output $output): bool
    {
        return $user->isAdmin()
            || ($user->isViewer() && $user->is_active)
            || $this->hasOutputRelationship($user, $output);
    }

    public function update(User $user, Output $output): bool
    {
        return $user->isAdmin() || $this->hasAuthorizedResponsibility($user, $output);
    }

    public function participateInDiscussion(User $user, Output $output): bool
    {
        return $user->isAdmin() || $this->hasOutputRelationship($user, $output);
    }

    private function hasAuthorizedResponsibility(User $user, Output $output): bool
    {
        if (! $user->isOperator() || ! $user->institution_id || ! $user->is_active) {
            return false;
        }

        return $output->institutions()
            ->where('institutions.id', $user->institution_id)
            ->wherePivot('role', 'responsible')
            ->exists();
    }

    private function hasOutputRelationship(User $user, Output $output): bool
    {
        if (! $user->isOperator() || ! $user->institution_id || ! $user->is_active) {
            return false;
        }

        return $output->institutions()
            ->where('institutions.id', $user->institution_id)
            ->exists();
    }
}
