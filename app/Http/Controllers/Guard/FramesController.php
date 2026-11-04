<?php

namespace App\Http\Controllers\Guard;

use App\Http\Controllers\Controller;
use App\Models\CapturedFrame;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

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
        // also the only frames the PAGE itself is handed: a row with no file
        // left in still printed its month heading, its day heading and a
        // "1 photo" count with no photo under either, so an empty camera read
        // as a long list of empty dates instead of saying it was empty.
        $visible = $frames->filter(fn (CapturedFrame $frame) => $frameExists->get($frame->id, false));

        return view('auth.guard_frames', [
            'frames' => $visible,
            'frameExists' => $frameExists,
            'framePositions' => $this->numberByPosition($visible),
            'frameCards' => $this->cardsForGallery($visible, $frameExists),
            'selectedDate' => $selectedDate,
        ]);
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
        $latest = $this->newestFirst($query)->get()->map(fn($f) => [
            'id' => $f->id,
            'position' => null, // filled below once the visible count is known
            'date' => $f->captured_date?->format('F d, Y') ?? '—',
            'date_iso' => $f->captured_date?->format('Y-m-d') ?? 'unknown',
            'time' => $f->captured_time ? \Carbon\Carbon::parse($f->captured_time)->format('h:i:s A') : '—',
            'camera' => $f->camera_name ?? 'Gate Camera',
            'url' => asset('storage/' . $f->image_path),
            'has_file' => (bool) ($f->image_path && Storage::disk('public')->exists($f->image_path)),
            'created_at' => $f->created_at?->toISOString(),
            // The warning travels with the rest: a flag raised on another
            // screen has to show up here without a reload, and the admin's
            // page reads the same fields.
            'flagged' => $f->isFlagged(),
            'flagged_at' => $f->flagged_at?->format('F d, Y h:i:s A'),
            'flagged_by' => $f->flagged_by,
        ])->values();

        // Position numbers count only the photos that actually appear (a
        // frame whose picture is gone is skipped by both views), so the
        // numbering matches what the page renders.
        $visibleCount = $latest->where('has_file', true)->count();
        $index = 0;
        $latest = $latest->map(function ($f) use (&$index, $visibleCount) {
            $f['position'] = $f['has_file'] ? ($visibleCount - $index) : null;
            if ($f['has_file']) $index++;
            return $f;
        });

        return response()->json([
            'total' => $total,
            'frames' => $latest,
            'latest_id' => $latest->first()['id'] ?? null,
        ]);
    }

    /**
     * Raise or lower the WARNING on one frame.
     *
     * The guard is the only one who can do this. They are the one looking at
     * the wall of photos and the one who can tell which vehicle is worth a
     * second look — the admin only ever sees the mark, never sets it.
     *
     * It is a toggle rather than two separate controls because the reason to
     * take one back is usually "that was a mistake": the same tap, backwards.
     *
     * @return \Illuminate\Http\JsonResponse  the frame's new state
     */
    public function toggleFlag(Request $request, CapturedFrame $frame)
    {
        $guard = Auth::guard('guard')->user();

        if ($frame->isFlagged()) {
            $frame->update(['flagged_at' => null, 'flagged_by' => null]);
            $flagged = false;
        } else {
            $frame->update([
                'flagged_at' => now(),
                'flagged_by' => $guard->name ?? 'Guard',
            ]);
            $flagged = true;
        }

        return response()->json([
            'flagged' => $flagged,
            'flagged_at' => $frame->flagged_at?->format('F d, Y h:i:s A'),
            'flagged_by' => $frame->flagged_by,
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
     * and it is worked out again on every render.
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
     * A frame whose picture has been deleted must not be rendered as a broken
     * tile, so `has_file` comes from the check index() already did rather
     * than repeating it.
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
}
