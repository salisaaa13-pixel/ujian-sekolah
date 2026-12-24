<?php

namespace App\Policies;

use App\Models\Attempt;
use App\Models\Exam;
use App\Models\User;

class AttemptPolicy
{
    public function viewAsStudent(User $user, Attempt $attempt): bool
    {
        if ($user->tenant_id !== $attempt->tenant_id || ! $user->isStudent()) {
            return false;
        }

        return $attempt->participant()
            ->where('tenant_id', $user->tenant_id)
            ->where('student_id', $user->id)
            ->exists();
    }

    public function grade(User $user, Attempt $attempt): bool
    {
        if ($user->tenant_id !== $attempt->tenant_id) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $exam = Exam::where('tenant_id', $attempt->tenant_id)->where('id', $attempt->exam_id)->first();

        return $user->isTeacher() && $exam && $exam->owner_user_id === $user->id;
    }
}
