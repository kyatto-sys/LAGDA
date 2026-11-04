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
    // Main page: every frame the filters allow, newest first.
    public function index(Request $request)
    {
        $query = CapturedFrame::query();

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('camera_name', 'like', '%' . $request->search . '%')
                  ->orWhere('captured_date', 'like', '%' . $request->search . '%')
                  ->orWhere('captured_time', 'like', '%' . $request->search . '%')
                  ->orWhere('id', $request->search);
            });
        }

        // Dates that have not happened yet have no frames and must not be
        // usable: a future date is ignored, so the page falls back to
        // showing every date.
        $selectedDate = ($request->filled('date') && $request->date <= now()->toDateString())
            ? $request->date
            : null;

        if ($selectedDate) {
            $query->whereDate('captured_date', $selectedDate);
        }

        // No pagination: the page is a photo timeline, so it carries every
        // frame and you scroll through it the way Google Photos does instead
        // of stepping through page numbers. Images are lazy, so only what is
        // actually on screen is downloaded.
        $frames = $this->newestFirst($query)->get();

        // One existence check per frame, shared by the phone table and the
        // gallery. With no pagination this walks every row, and checking each
        // file twice would double the stat() calls per page load.
        $frameExists = $frames->mapWithKeys(fn (CapturedFrame $frame) => [
            $frame->id => (bool) ($frame->image_path && Storage::disk('public')->exists($frame->image_path)),
        ]);

        // Both views skip a frame whose picture is gone, so the numbering
        // counts only the photos that actually appear on the page. Those are
        // also the only frames the PAGE itself is handed. A row with no file
        // left in still printed its month heading, its day heading and a
        // "1 photo" count with no photo under either — a database copied
        // without storage/app/public (a fresh localhost) rendered a long list
        // of empty dates instead of saying there was nothing to show.
        $visible = $frames->filter(fn (CapturedFrame $frame) => $frameExists->get($frame->id, false));

        return view('auth.admin_frames', [
            'frames' => $visible,
            'frameExists' => $frameExists,
            'framePositions' => $this->numberByPosition($visible),
            'frameCards' => $this->cardsForGallery($visible, $frameExists),
            'selectedDate' => $selectedDate,
        ]);
    }

    /**
     * Newest capture first, with the id as a tiebreak.
     *
     * The page is a timeline of WHEN the photo was taken, so it orders by the
     * capture moment — captured_date, then captured_time — not by created_at.
     * created_at is when the row reached the server: frames synced from the
     * Pi in a batch all carry the upload time, so ordering by it scrambled
     * the timeline (an older capture uploaded later sat above a newer one).
     *
     * The id stays as the final tiebreak because several captures routinely
     * land in the same second: without it MySQL may return tied rows in any
     * order, two queries over the same rows can disagree, and the poller
     * reads any disagreement as "the list changed" — rebuilding the gallery
     * every three seconds for as long as the page stayed open.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<CapturedFrame>  $query
     * @return \Illuminate\Database\Eloquent\Builder<CapturedFrame>
     */
    private function newestFirst($query)
    {
        return $query
            ->orderByDesc('captured_date')
            ->orderByDesc('captured_time')
            ->orderByDesc('id');
    }

    /**
     * Numbers the photos the way the page reads them: #1 is the oldest photo
     * on screen and the count runs up to the newest at the top.
     *
     * The number is the frame's position in the timeline, not its database id,
     * and it is worked out again on every render. Deleting a frame therefore
     * closes the gap instead of leaving a hole, so the sequence stays 1..N and
     * never has to be renumbered by hand.
     *
     * @param  \Illuminate\Support\Collection<int, CapturedFrame>  $frames  newest first
     * @return array<int, int>  frame id => frame number
     */
    private function numberByPosition($frames)
    {
        $numbers = [];
        $total = $frames->count();

        foreach ($frames->values() as $index => $frame) {
            $numbers[$frame->id] = $total - $index;
        }

        return $numbers;
    }

    /**
     * Turns the page of frames into the gallery's building blocks: grouped by
     * capture date (newest day first) so each group can carry its own heading.
     *
     * Nothing is measured off disk here — the grid gives every photo the same
     * cell and CSS decides its size, so there is no per-photo geometry for the
     * server to work out. A frame whose picture has been deleted must not be
     * rendered as a broken tile, so `has_file` comes from the check index()
     * already did rather than repeating it.
     *
     * @param  \Illuminate\Support\Collection<int, CapturedFrame>  $frames
     * @param  \Illuminate\Support\Collection<int, bool>  $exists  frame id => file still present
     * @return \Illuminate\Support\Collection<string, \Illuminate\Support\Collection<int, array<string, mixed>>>
     */
    private function cardsForGallery($frames, $exists)
    {
        $cards = $frames->map(fn (CapturedFrame $frame) => [
            'frame' => $frame,
            'has_file' => $exists->get($frame->id, false),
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
                  ->orWhere('captured_date', 'like', '%' . $request->search . '%')
                  ->orWhere('captured_time', 'like', '%' . $request->search . '%')
                  ->orWhere('id', $request->search);
            });
        }

        // Same future-date rule as the page render: a date that has not
        // happened yet is ignored, so the poll and the page always agree.
        if ($request->filled('date') && $request->date <= now()->toDateString()) {
            $query->whereDate('captured_date', $request->date);
        }

        $total = $query->count();

        // The light path carries ids only. The page now holds every photo, so
        // sending the whole list every three seconds would mean tens of
        // kilobytes per poll just to notice that nothing changed — the caller
        // only needs the ids, and asks for ?full=1 once when they differ.
        $ids = $this->newestFirst($query)->pluck('id');

        $payload = [
            'total' => $total,
            'latest_id' => $ids->first(),
            'ids' => $ids->all(),
        ];

        if ($request->boolean('full')) {
            $frames = $this->newestFirst($query)->get();

            // Same numbering the page was rendered with: positions over the
            // photos that have a file, so a rebuilt gallery keeps the numbers
            // the admin is already reading.
            $exists = $frames->mapWithKeys(fn (CapturedFrame $frame) => [
                $frame->id => (bool) ($frame->image_path && Storage::disk('public')->exists($frame->image_path)),
            ]);

            $visible = $frames->filter(fn (CapturedFrame $frame) => $exists->get($frame->id, false));
            $positions = $this->numberByPosition($visible);

            $payload['frames'] = $frames->map(fn (CapturedFrame $frame) => [
                'id' => $frame->id,
                'position' => $positions[$frame->id] ?? null,
                'has_file' => $exists->get($frame->id, false),
                'date' => $frame->captured_date?->format('F d, Y') ?? '—',
                'date_iso' => $frame->captured_date?->format('Y-m-d') ?? 'unknown',
                'time' => $frame->captured_time ? \Carbon\Carbon::parse($frame->captured_time)->format('h:i:s A') : '—',
                'camera' => $frame->camera_name ?? 'Gate Camera',
                'url' => asset('storage/' . $frame->image_path),
                'created_at' => $frame->created_at?->toISOString(),
                // The warning a guard raised, so the icon appears on a frame
                // that arrives after the page was opened, not only on the
                // ones already on screen when it loaded.
                'flagged' => $frame->isFlagged(),
                'flagged_at' => $frame->flagged_at?->format('F d, Y h:i:s A'),
                'flagged_by' => $frame->flagged_by,
            ])->values();
        }

        return response()->json($payload);
    }

    // Delete a single captured frame (and its image file). The frames page no
    // longer offers this from the picture itself — it is reached by selecting
    // the frame and using the toolbar, or via bulkDestroy — but the endpoint
    // stays, since deleting one frame is a thing an admin may want to script.
    public function destroy(Request $request, CapturedFrame $frame)
    {
        $request->validate([
            'confirm' => 'required|string|in:DELETE',
        ]);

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
            'confirm' => 'required|string|in:DELETE',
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
