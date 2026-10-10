<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CapturedFrame;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

// CAPTURED FRAMES CONTROLLER (Admin)
// Handles the "frames" page — the list of photos taken by the camera.
// Its job: fetch the CapturedFrames from the database,
// filter by camera name or date, then show them in the view.
class CapturedFramesController extends Controller
{
    // Main page: show all frames (8 per page) with search/date filter.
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

        // 60 a page: the desktop gallery lays the photos out in justified
        // rows, and 10 at a time left barely one row plus a stub.
        $frames = $query->latest()->paginate(60);

        return view('auth.admin_frames', [
            'frames' => $frames,
            'frameCards' => $this->cardsForGallery($frames->getCollection()),
        ]);
    }

    /**
     * Turns the page of frames into the gallery's building blocks: grouped by
     * capture date (newest day first) so each group can carry its own heading.
     *
     * Nothing is measured off disk here — the grid gives every photo the same
     * cell and CSS decides its size, so there is no per-photo geometry for the
     * server to work out. `has_file` is the one thing worth checking: a frame
     * whose picture has been deleted must not be rendered as a broken tile.
     *
     * @param  \Illuminate\Support\Collection<int, CapturedFrame>  $frames
     * @return \Illuminate\Support\Collection<string, \Illuminate\Support\Collection<int, array<string, mixed>>>
     */
    private function cardsForGallery($frames)
    {
        $cards = $frames->map(fn (CapturedFrame $frame) => [
            'frame' => $frame,
            'has_file' => (bool) ($frame->image_path && Storage::disk('public')->exists($frame->image_path)),
        ]);

        return $cards->groupBy(fn (array $card) => optional($card['frame']->captured_date)->format('Y-m-d') ?? 'unknown');
    }

    // Polling endpoint for auto-reload: returns latest frames + count for current filters.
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
        // Same page size as index() so a live update never shrinks the grid.
        $perPage = 60;
        $latest = $query->latest()->take($perPage)->get()->map(fn($f) => [
            'id' => $f->id,
            'date' => $f->captured_date?->format('F d, Y') ?? '—',
            'date_iso' => $f->captured_date?->format('Y-m-d') ?? 'unknown',
            'time' => $f->captured_time ? \Carbon\Carbon::parse($f->captured_time)->format('h:i:s A') : '—',
            'camera' => $f->camera_name ?? 'Gate Camera',
            'url' => asset('storage/' . $f->image_path),
            'created_at' => $f->created_at?->toISOString(),
        ])->values();

        return response()->json([
            'total' => $total,
            'per_page' => $perPage,
            'frames' => $latest,
            'latest_id' => $latest->first()['id'] ?? null,
        ]);
    }

    // Delete a single captured frame (and its image file) after the admin
    // confirms via the verification popup on the frames page.
    public function destroy(CapturedFrame $frame)
    {
        if ($frame->image_path) {
            Storage::disk('public')->delete($frame->image_path);
        }

        $frame->delete();

        return redirect()
            ->route('admin.captured_frames')
            ->with('success', 'Captured frame #' . $frame->id . ' has been deleted.');
    }

    // Bulk delete: delete multiple captured frames at once (checkbox selection).
    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:captured_frames,id',
        ]);

        $frames = CapturedFrame::whereIn('id', $request->ids)->get();

        foreach ($frames as $frame) {
            if ($frame->image_path) {
                Storage::disk('public')->delete($frame->image_path);
            }
            $frame->delete();
        }

        return redirect()
            ->route('admin.captured_frames')
            ->with('success', count($frames) . ' captured frame(s) have been deleted.');
    }
}
