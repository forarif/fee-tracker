<?php

namespace App\Policies;

use App\Models\ReminderDraft;
use App\Models\User;

class ReminderDraftPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function approve(User $user, ReminderDraft $draft): bool
    {
        return true;
    }
}
