<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CapturedFrame;
use Illuminate\Http\Request;

// CONTROLLER NG CAPTURED FRAMES (Admin)
// Naghahawak sa "frames" page — ang listahan ng mga larawang kuha ng camera.
// Ang gawain nito: kunin ang mga CapturedFrame mula sa database,
// pwedeng salain ayon sa camera name o petsa, tapos ipakita sa view.
class CapturedFramesController extends Controller
{
    // Main page: ipakita ang lahat ng frames (8 kada page) na may search/date filter.
    public function index(Request $request)
    {
        $query = CapturedFrame::query();

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('camera_name', 'like', '%' . $request->search . '%')
                  ->orWhere('id', $request->search);
            });
        }

        if ($request->date) {
            $query->whereDate('captured_date', $request->date);
        }

        $frames = $query->latest()->paginate(10);

        return view('auth.admin_frames', compact('frames'));
    }
}
