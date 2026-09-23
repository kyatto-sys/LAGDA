<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Spatie\LaravelImageOptimizer\Facades\ImageOptimizer;

// FIRST-TIME SETUP CONTROLLER
// This is the first page a new student sees after logging in
// (when the account was created by the admin and has no password of its own yet).
// Here they set: (1) their own PASSWORD, (2) their PHOTO (so the
// guard can recognize them at the gate), and (3) their DEPARTMENT/college.
class SetupController extends Controller
{
    // Show the setup form — BUT if already done, go straight to the dashboard.
    public function show(Request $request)
    {
        if ($request->user()->setup_completed) {
            return redirect()->route('dashboard');
        }
        return view('auth.first_time_setup');
    }

    // ACTION: save the password, photo, and department.
    // The photo is stored in the 'student_photos' folder of the public disk
    // (it will be used by the guard and the kiosk's LCD).
    public function complete(Request $request)
    {
        $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()->symbols()],
            'photo' => ['required', 'image', 'max:10240'],
            'department' => ['required', 'string', 'in:CET,CTE,CABEIHM,CICS,CAS,CCJE'],
        ]);

        $user = $request->user();

        $user->password = Hash::make($request->password);

        if ($request->hasFile('photo')) {
            try {
                $file = $request->file('photo');
                $compressed = $this->compressImage($file);
                $path = $compressed->store('student_photos', 'public');

                try {
                    $fullPath = storage_path('app/public/' . $path);
                    if (file_exists($fullPath)) {
                        ImageOptimizer::optimize($fullPath);
                    }
                } catch (\Throwable $e) {
                    // Optional optimizer not available — GD compression already applied
                }

                $user->photo = $path;
            } catch (\Throwable $e) {
                return back()->withErrors(['Failed to upload photo. Please try again.'])->withInput();
            }
        }

        $user->department = $request->department;
        $user->setup_completed = true;

        try {
            $user->save();
        } catch (\Throwable $e) {
            return back()->withErrors(['Failed to save setup. Please try again.'])->withInput();
        }

        return redirect()->route('dashboard')->with('success', 'Setup complete!');
    }

    // Resize + recompress the uploaded photo with GD so large camera photos
    // are shrunk well below storage/QR usage limits.
    private function compressImage($file)
    {
        $maxDim = 1024;
        $info = getimagesize($file->getPathname());
        if ($info === false) {
            return $file;
        }

        [$width, $height, $type] = $info;
        $src = match ($type) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($file->getPathname()),
            IMAGETYPE_PNG  => imagecreatefrompng($file->getPathname()),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? imagecreatefromwebp($file->getPathname()) : false,
            IMAGETYPE_GIF  => imagecreatefromgif($file->getPathname()),
            default        => false,
        };

        if ($src === false) {
            return $file;
        }

        $scale = min(1, $maxDim / max($width, $height));
        $newW = max(1, (int) round($width * $scale));
        $newH = max(1, (int) round($height * $scale));

        $dst = imagecreatetruecolor($newW, $newH);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $newW, $newH, $transparent);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $width, $height);

        $tmp = tempnam(sys_get_temp_dir(), 'lagda_photo_') . '.jpg';
        imagejpeg($dst, $tmp, 80);
        imagedestroy($src);
        imagedestroy($dst);

        return new \Illuminate\Http\UploadedFile(
            $tmp,
            $file->getClientOriginalName() . '.jpg',
            'image/jpeg',
            filesize($tmp),
            true
        );
    }
}