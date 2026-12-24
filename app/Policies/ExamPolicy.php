<?php

namespace App\Policies;

use App\Models\Exam;
use App\Models\User;

class ExamPolicy
{
    public function manage(User $user, Exam $exam): bool
    {
        if ($user->tenant_id !== $exam->tenant_id) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isTeacher() && $exam->owner_user_id === $user->id;
    }

    public function viewStudent(User $user, Exam $exam): bool
    {
        if ($user->tenant_id !== $exam->tenant_id || ! $user->isStudent() || $exam->status !== 'published') {
            return false;
        }

        return $exam->participants()
            ->where('tenant_id', $user->tenant_id)
            ->where('student_id', $user->id)
            ->exists();
    }
}
