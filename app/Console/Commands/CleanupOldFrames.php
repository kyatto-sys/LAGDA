<?php

namespace App\Console\Commands;

use App\Models\CapturedFrame;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanupOldFrames extends Command
{
    protected $signature = 'cleanup:frames {--days=30}';
    protected $description = 'Delete captured frames older than N days to save storage';

    public function handle()
    {
        $days = (int) $this->option('days');
        $cutoff = now()->subDays($days);

        $frames = CapturedFrame::where('created_at', '<', $cutoff)->get();
        $deleted = 0;

        foreach ($frames as $frame) {
            if ($frame->image_path) {
                Storage::disk('public')->delete($frame->image_path);
            }
            $frame->delete();
            $deleted++;
        }

        $this->info("Deleted {$deleted} frame(s) older than {$days} days.");
    }
}
