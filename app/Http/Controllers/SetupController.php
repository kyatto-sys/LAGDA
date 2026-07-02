<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class SetupController extends Controller
{
    public function show(Request $request)
    {
        if ($request->user()->setup_completed) {
            return redirect()->route('dashboard');
        }
        return view('auth.first_time_setup');
    }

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