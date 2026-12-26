<?php

namespace App\Policies;

use App\Models\LessonPlan;
use App\Models\User;

class LessonPlanPolicy
{
    public function manage(User $user, LessonPlan $plan): bool
    {
        return $user->isAdmin() || $plan->teacher_id === $user->teacher?->id;
    }
}
