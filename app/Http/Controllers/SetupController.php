<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class SetupController extends Controller
{
    public function show()
    {
        return view('auth.first_time_setup');
    }

    public function complete(Request $request)
    {
        $request->validate([
            'password' => ['required', 'confirmed', 'min:8'],
            'photo' => ['required', 'image', 'max:2048'],
            'department' => ['required', 'string'],
        ]);

        $user = $request->user();

        $user->password = Hash::make($request->password);

        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('student_photos', 'public');
            $user->photo = $path;
        }

        $user->department = $request->department;
        $user->setup_completed = true;

        $user->save();

        return redirect()->route('dashboard')->with('success', 'Setup complete!');
    }
}