<?php

namespace App\Policies;

use App\Models\Maintenance;
use App\Models\User;

class MaintenancePolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, Maintenance $maintenance): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Maintenance $maintenance): bool
    {
        return false;
    }

    public function delete(User $user, Maintenance $maintenance): bool
    {
        return false;
    }

    public function restore(User $user, Maintenance $maintenance): bool
    {
        return false;
    }

    public function forceDelete(User $user, Maintenance $maintenance): bool
    {
        return false;
    }
}
