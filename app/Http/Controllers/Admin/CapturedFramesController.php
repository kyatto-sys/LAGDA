<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CapturedFrame;
use Illuminate\Http\Request;

class CapturedFramesController extends Controller
{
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

        $frames = $query->latest()->paginate(8);

        return view('auth.admin_frames', compact('frames'));
    }
}
