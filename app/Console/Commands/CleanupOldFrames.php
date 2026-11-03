<?php

namespace App\Console\Commands;

use App\Models\CapturedFrame;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanupOldFrames extends Command
{
    protected $signature = 'cleanup:frames {--days=30} {--force : Permanently delete old frames. Without --force, this command only previews.} {--dry-run : List candidates without deleting any files or rows.}';
    protected $description = 'Preview or permanently delete captured frames older than N days to save storage';

    public function handle()
    {
        $days = (int) $this->option('days');
        $cutoff = now()->subDays($days);
        $frames = CapturedFrame::where('created_at', '<', $cutoff)->get();

        if ($frames->isEmpty()) {
            $this->info("No captured frames older than {$days} days were found.");

            return self::SUCCESS;
        }

        if ($this->option('dry-run') || ! $this->option('force')) {
            $this->warn("Preview only: {$frames->count()} frame(s) match the age cutoff ({$days} days)." );
            $this->info('No files were deleted. Re-run with --force to permanently remove them.');

            return self::SUCCESS;
        }

        $deleted = 0;

        foreach ($frames as $frame) {
            if ($frame->image_path) {
                Storage::disk('public')->delete($frame->image_path);
            }
            $frame->delete();
            $deleted++;
        }

        $this->info("Deleted {$deleted} frame(s) older than {$days} days.");

        return self::SUCCESS;
    }
}
