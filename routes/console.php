<?php

use App\Services\AttachmentService;
use App\Services\AttemptService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('exams:finalize-due', function (AttemptService $attempts) {
    $count = $attempts->finalizeDueAttempts(100);
    $this->info("Finalized {$count} due attempt(s).");
})->purpose('Finalize expired in_progress exam attempts (Rules R40)');

Artisan::command('attachments:cleanup', function (AttachmentService $attachments) {
    $count = $attachments->cleanupExpired();
    $this->info("Cleaned up {$count} expired/deleting attachment(s).");
})->purpose('Cleanup expired reservations and unattached staged files (Rules R72)');

Schedule::command('exams:finalize-due')->everyMinute()->withoutOverlapping(2)->onOneServer();
Schedule::command('attachments:cleanup')->hourly()->withoutOverlapping(10)->onOneServer();
