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
            'photo' => ['required', 'image', 'max:2048'],
            'department' => ['required', 'string', 'in:CET,CTE,CABEIHM,CICS,CAS,CCJE'],
        ]);

        $user = $request->user();

        $user->password = Hash::make($request->password);

        if ($request->hasFile('photo')) {
            try {
                $path = $request->file('photo')->store('student_photos', 'public');

                // Compress photo to save storage — skip if optimizer not available
                try {
                    $fullPath = storage_path('app/public/' . $path);
                    if (file_exists($fullPath)) {
                        ImageOptimizer::optimize($fullPath);
                    }
                } catch (\Throwable $e) {
                    // Compression failed — photo is still saved, that's fine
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
}