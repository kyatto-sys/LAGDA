<?php

namespace App\Console\Commands;

use App\Models\CapturedFrame;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Backfill captured_frames rows from image files that exist on disk but
 * have no matching database row (e.g. after a failed upload or an
 * accidental row deletion). This "retrieves" frames whose evidence image
 * survived even when the row did not.
 */
class BackfillCapturedFrames extends Command
{
    protected $signature = 'frames:backfill {--dir=violations : Directory (relative to the public disk) to scan} {--dry-run : List candidates without writing any rows}';

    protected $description = 'Create captured_frames rows for image files on disk that are missing from the database';

    public function handle()
    {
        $disk = Storage::disk('public');
        $dir = trim($this->option('dir'), '/');

        if (!$disk->exists($dir)) {
            $this->error("Directory does not exist on the public disk: {$dir}");
            return self::FAILURE;
        }

        $files = $disk->allFiles($dir);
        $imageFiles = array_values(array_filter($files, function ($f) {
            return (bool) preg_match('/\.(jpe?g|png|gif|webp|bmp)$/i', $f);
        }));

        if (empty($imageFiles)) {
            $this->info("No image files found in {$dir}.");
            return self::SUCCESS;
        }

        // Existing image paths for dedupe.
        $existing = CapturedFrame::pluck('image_path')->flip();

        $created = 0;
        $skipped = 0;

        foreach ($imageFiles as $file) {
            if (isset($existing[$file])) {
                $skipped++;
                continue;
            }

            $fullPath = $disk->path($file);
            $mtime = @filemtime($fullPath) ?: time();
            $date = date('Y-m-d', $mtime);
            $time = date('H:i:s', $mtime);

            $this->line("Candidate: {$file} ({$date} {$time})");

            if ($this->option('dry-run')) {
                continue;
            }

            CapturedFrame::create([
                'camera_name'   => 'YOLO Gate Camera',
                'image_path'    => $file,
                'captured_date' => $date,
                'captured_time' => $time,
            ]);
            $created++;
        }

        $this->info("Scanned " . count($imageFiles) . " image(s): created {$created}, skipped {$skipped} (already in DB).");
        if ($this->option('dry-run')) {
            $this->warn('Dry run: no rows were written. Re-run without --dry-run to apply.');
        }

        return self::SUCCESS;
    }
}
