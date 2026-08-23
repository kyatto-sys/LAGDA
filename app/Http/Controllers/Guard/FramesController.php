<?php

namespace App\Http\Controllers\Guard;

use App\Http\Controllers\Controller;
use App\Models\CapturedFrame;
use Illuminate\Http\Request;

class FramesController extends Controller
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

        $frames = $query->latest()->paginate(10);

        return view('auth.guard_frames', compact('frames'));
    }

    public function poll(Request $request)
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

        $total = $query->count();
        $latest = $query->latest()->take(10)->get()->map(fn($f) => [
            'id' => $f->id,
            'date' => $f->captured_date?->format('F d, Y') ?? '—',
            'time' => $f->captured_time ? \Carbon\Carbon::parse($f->captured_time)->format('h:i:s A') : '—',
            'camera' => $f->camera_name ?? 'Gate Camera',
            'url' => asset('storage/' . $f->image_path),
            'created_at' => $f->created_at?->toISOString(),
        ])->values();

        return response()->json([
            'total' => $total,
            'frames' => $latest,
            'latest_id' => $latest->first()['id'] ?? null,
        ]);
    }
}
