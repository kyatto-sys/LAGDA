<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

// CONTROLLER NG FIRST-TIME SETUP
// Ito ang unang pahina na makikita ng bagong estudyante pagkatapos mag-login
// (kapag ang account ay gawa ng admin at wala pang sariling password).
// Dito nila itinakda: (1) sariling PASSWORD, (2) kanilang PHOTO (para
// makilala ng guard sa gate), at (3) ang kanilang DEPARTMENT/college.
class SetupController extends Controller
{
    // Ipakita ang setup form — PERO kung tapos na, diretso na sa dashboard.
    public function show(Request $request)
    {
        if ($request->user()->setup_completed) {
            return redirect()->route('dashboard');
        }
        return view('auth.first_time_setup');
    }

    // AKSIYON: i-save ang password, photo, at department.
    // Ang photo ay iniimbak sa 'student_photos' folder ng public disk
    // (magagamit ito ng guard at ng LCD sa kiosk).
    public function complete(Request $request)
    {
        $request->validate([
            'password' => ['required', 'confirmed', 'min:8'],
            'photo' => ['required', 'image', 'max:2048'],
            'department' => ['required', 'string', 'in:CET,CTE,CABEIHM,CICS,CAS,CCJE'],
        ]);

        $user = $request->user();

        $user->password = Hash::make($request->password);

        if ($request->hasFile('photo')) {
            try {
                $path = $request->file('photo')->store('student_photos', 'public');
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