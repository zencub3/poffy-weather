<?php

namespace App\Console\Commands;

use App\Models\QuizAttempt;
use Illuminate\Console\Command;

class ExpireDailyQuizzes extends Command
{
    protected $signature = 'quiz:expire';

    protected $description = 'Expire unfinished rounds from previous Philippine calendar days';

    public function handle(): int
    {
        $count = QuizAttempt::where('status', 'in_progress')
            ->where('started_at', '<', now('Asia/Manila')->startOfDay()->utc())
            ->update(['status' => 'abandoned']);
        $this->info("Expired {$count} previous-day rounds.");

        return self::SUCCESS;
    }
}
