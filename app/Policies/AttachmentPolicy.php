<?php

namespace App\Policies;

use App\Models\Answer;
use App\Models\Attachment;
use App\Models\Attempt;
use App\Models\Exam;
use App\Models\User;

class AttachmentPolicy
{
    /**
     * Authorize downloading/streaming an attachment (Rules R54, R71).
     */
    public function read(User $user, Attachment $attachment): bool
    {
        if ($user->tenant_id !== $attachment->tenant_id) {
            return false;
        }

        if ($attachment->state !== 'ready') {
            return false;
        }

        $exam = Exam::where('tenant_id', $attachment->tenant_id)->where('id', $attachment->exam_id)->first();
        if (! $exam) {
            return false;
        }

        $isStaffManager = $user->isAdmin() || ($user->isTeacher() && $exam->owner_user_id === $user->id);

        if (in_array($attachment->target_type, ['question', 'option'], true)) {
            if ($isStaffManager) {
                return true;
            }
            if (! $user->isStudent() || ! $attachment->is_attached || $exam->status !== 'published') {
                return false;
            }

            $participant = $exam->participants()->where('tenant_id', $user->tenant_id)->where('student_id', $user->id)->first();
            if (! $participant) {
                return false;
            }

            $attempt = Attempt::where('tenant_id', $user->tenant_id)->where('participant_id', $participant->id)->first();
            if (! $attempt) {
                return false;
            }

            if ($attempt->status === 'in_progress' && now('UTC')->lt($attempt->expires_at)) {
                return true;
            }

            return $attempt->status === 'submitted' && $exam->isResultsReleased();
        }

        // Answer attachment
        $answer = Answer::where('tenant_id', $attachment->tenant_id)->where('id', $attachment->answer_id)->first();
        if (! $answer) {
            return false;
        }

        $attempt = Attempt::where('tenant_id', $attachment->tenant_id)->where('id', $answer->attempt_id)->first();
        if (! $attempt) {
            return false;
        }

        if ($isStaffManager) {
            return $attempt->status === 'submitted' && $attachment->is_attached;
        }

        if (! $user->isStudent() || $attachment->uploaded_by_user_id !== $user->id) {
            return false;
        }

        if ($attempt->status === 'in_progress' && now('UTC')->lt($attempt->expires_at)) {
            return true;
        }

        return $attempt->status === 'submitted' && $attachment->is_attached && $exam->isResultsReleased();
    }
}
