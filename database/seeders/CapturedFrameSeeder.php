<?php

namespace Database\Seeders;

use App\Models\CapturedFrame;
use Illuminate\Database\Seeder;

// SEEDER: CAPTURED FRAME — gumagawa ng 24 na pekeng camera frames.
// Para may makita ang admin sa frames page habang nasa development.
// (Sa totoong buhay, ang LAGDA-YOLO camera ang siyang gumagawa nito.)
class CapturedFrameSeeder extends Seeder
{
    public function run(): void
    {
        $cameras = ['Main Gate Camera', 'South Entrance', 'North Gate', 'Parking Lot C'];

        $frames = [];
        for ($i = 0; $i < 24; $i++) {
            $date = now()->subDays(rand(0, 365));
            $frames[] = [
                'camera_name'   => $cameras[array_rand($cameras)],
                'image_path'    => 'frames/frame_' . str_pad($i + 1, 3, '0', STR_PAD_LEFT) . '.jpg',
                'captured_date' => $date->format('Y-m-d'),
                'captured_time' => sprintf('%02d:%02d:%02d', rand(0, 23), rand(0, 59), rand(0, 59)),
                'created_at'    => $date,
                'updated_at'    => $date,
            ];
        }

        foreach ($frames as $frame) {
            CapturedFrame::create($frame);
        }
    }
}
