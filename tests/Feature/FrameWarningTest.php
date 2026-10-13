<?php

// ============================================================
// TEST: FRAME WARNINGS â€” the guard raising a warning on a captured
// frame, and the mark it leaves for both panels.
//
// The rule these hold in place: the GUARD sets a warning and the ADMIN only
// ever sees one. The button lives in the full-size view, never on the tile,
// and a photo carries a mark only once a warning actually exists.
// ============================================================

use App\Models\CapturedFrame;
use App\Models\Guard;
use Illuminate\Support\Facades\Storage;

// A frame with a picture on disk, so the gallery renders it at all â€” both
// panels skip a frame whose file has gone missing.
function makeFrame(array $overrides = []): CapturedFrame
{
    Storage::disk('public')->put('frames/test-frame.jpg', 'not-really-a-jpeg');

    return CapturedFrame::create(array_merge([
        'camera_name' => 'Gate Camera',
        'image_path' => 'frames/test-frame.jpg',
        'captured_date' => now()->toDateString(),
        'captured_time' => now()->format('H:i:s'),
    ], $overrides));
}

function makeGuard(): Guard
{
    return Guard::factory()->create([
        'name' => 'Juan Dela Cruz',
        'email' => 'gate@lagda.edu',
    ]);
}

// The Admin model has no factory â€” the admins table is seeded by hand.
function makeAdmin(): \App\Models\Admin
{
    return \App\Models\Admin::create([
        'name' => 'Test Admin',
        'email' => 'admin@lagda.edu',
        'password' => \Illuminate\Support\Facades\Hash::make('password'),
    ]);
}

// The gallery's MARKUP, with the poller's <script> lifted out.
//
// The icon's class also appears inside that script, as the string the poller
// builds new tiles from â€” counting it there would be measuring the JavaScript
// rather than what the browser is handed.
function renderedTiles(string $html): string
{
    return preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html);
}

test('a guard can raise a warning on a captured frame', function () {
    $frame = makeFrame();

    $this->actingAs(makeGuard(), 'guard')
        ->post(route('guard.frames.flag', $frame))
        ->assertOk()
        ->assertJson(['flagged' => true]);

    $frame->refresh();
    expect($frame->flagged_at)->not->toBeNull();
});

test('raising a warning records which guard raised it', function () {
    $frame = makeFrame();

    $this->actingAs(makeGuard(), 'guard')
        ->post(route('guard.frames.flag', $frame))
        ->assertOk();

    expect($frame->refresh()->flagged_by)->toBe('Juan Dela Cruz');
});

test('tapping the warning again takes it back off', function () {
    $frame = makeFrame();
    $guard = makeGuard();

    $this->actingAs($guard, 'guard')->post(route('guard.frames.flag', $frame))->assertOk();
    expect($frame->refresh()->flagged_at)->not->toBeNull();

    $this->actingAs($guard, 'guard')->post(route('guard.frames.flag', $frame))->assertOk();

    $frame->refresh();
    expect($frame->flagged_at)->toBeNull()
        ->and($frame->flagged_by)->toBeNull();
});

test('the warning route requires a signed-in guard', function () {
    $frame = makeFrame();

    $this->post(route('guard.frames.flag', $frame))->assertRedirect(route('guard.login'));

    expect($frame->refresh()->flagged_at)->toBeNull();
});

test('a student cannot raise a warning on a frame', function () {
    $frame = makeFrame();
    $student = \App\Models\User::factory()->create();

    $this->actingAs($student)
        ->post(route('guard.frames.flag', $frame))
        ->assertRedirect(route('guard.login'));

    expect($frame->refresh()->flagged_at)->toBeNull();
});

test('the guard page carries every identifier its warning button needs', function () {
    $html = $this->actingAs(makeGuard(), 'guard')->get(route('guard.frames'))->assertOk()->getContent();

    // The button's handler reads each of these. Any one of them missing is
    // a ReferenceError at tap time â€” which surfaces only as "Could not save
    // the warning", with nothing said about the real cause. That is exactly
    // what happened once already: the endpoint URL was dropped while the
    // handler was being moved between scopes, and no other test noticed
    // because the page still rendered and the route still worked.
    expect($html)->toContain('const flagUrl =');
    expect($html)->toContain('window.toggleFrameFlag');
    expect($html)->toContain('window.renderModalFlag');
    expect($html)->toContain('id="modalFlagBtn"');
    expect($html)->toContain('id="modalFlagLabel"');
});

test("the guard's full-size view carries the warning button", function () {
    $this->actingAs(makeGuard(), 'guard')
        ->get(route('guard.frames'))
        ->assertOk()
        // The button is in the full-size view, so it is on the page but not
        // inside any tile.
        ->assertSee('modalFlagBtn')
        ->assertSee('Raise warning');
});

test('the guard page has no warning button on the photo tiles', function () {
    makeFrame();

    $html = renderedTiles(
        $this->actingAs(makeGuard(), 'guard')->get(route('guard.frames'))->assertOk()->getContent()
    );

    // Exactly ONE control on the page: the one in the full-size view. A
    // warning is raised by looking at the photo properly, so no button is
    // left sitting on a small tile where a scrolling thumb can hit it.
    expect(substr_count($html, 'class="frame-flag-btn'))->toBe(1);
});

test('a tile shows the warning mark only when the frame has one', function () {
    $frame = makeFrame();
    $guard = makeGuard();

    $plain = renderedTiles($this->actingAs($guard, 'guard')->get(route('guard.frames'))->getContent());
    expect(substr_count($plain, 'class="frame-flag"'))->toBe(0);

    $this->actingAs($guard, 'guard')->post(route('guard.frames.flag', $frame));

    $flagged = renderedTiles($this->actingAs($guard, 'guard')->get(route('guard.frames'))->getContent());
    expect(substr_count($flagged, 'class="frame-flag"'))->toBe(1);
});

test('the admin sees the warning mark beside a flagged photo', function () {
    $frame = makeFrame(['flagged_at' => now(), 'flagged_by' => 'Juan Dela Cruz']);

    $admin = makeAdmin();

    $this->actingAs($admin, 'admin')
        ->get(route('admin.captured_frames'))
        ->assertOk()
        // Only the rendered tile carries the guard's actual name; the poller
        // builds its tooltip from the frame's data instead.
        ->assertSee('Warning raised by Juan Dela Cruz on', false);
});

test('the admin page has no way to raise a warning', function () {
    $frame = makeFrame();
    $admin = makeAdmin();

    $html = renderedTiles(
        $this->actingAs($admin, 'admin')->get(route('admin.captured_frames'))->assertOk()->getContent()
    );

    // Only the mark, never the control.
    expect(substr_count($html, 'frame-flag-btn'))->toBe(0);

    // And no route to reach for either: the guard panel is behind its own
    // login, so an admin is turned away before the controller is ever met.
    $this->actingAs($admin, 'admin')
        ->post('/guard/frames/' . $frame->id . '/flag')
        ->assertRedirect(route('guard.login'));

    expect($frame->refresh()->flagged_at)->toBeNull();
});

test('the frames poll reports the warning state', function () {
    $frame = makeFrame();
    $guard = makeGuard();

    $before = $this->actingAs($guard, 'guard')->get(route('guard.frames.poll'))->assertOk()->json('frames.0');
    expect($before['flagged'])->toBeFalse();

    $this->actingAs($guard, 'guard')->post(route('guard.frames.flag', $frame));

    $after = $this->actingAs($guard, 'guard')->get(route('guard.frames.poll'))->assertOk()->json('frames.0');
    expect($after['flagged'])->toBeTrue()
        ->and($after['flagged_by'])->toBe('Juan Dela Cruz')
        ->and($after['flagged_at'])->not->toBeNull();
});

test("an unflagged frame is not marked in the admin grid either", function () {
    makeFrame();

    $admin = makeAdmin();

    $html = renderedTiles(
        $this->actingAs($admin, 'admin')->get(route('admin.captured_frames'))->assertOk()->getContent()
    );

    expect(substr_count($html, 'class="frame-flag"'))->toBe(0);
});

test('the warning mark is deep yellow, not a pale one a photo swallows', function () {
    $css = file_get_contents(resource_path('css/admin_main.css'));

    // Pull out the mark's own rule: a hover or on-state colour elsewhere in
    // the file must not be able to stand in for it.
    preg_match('/\.frame-flag \{[^}]*\}/', $css, $m);
    $mark = $m[0] ?? '';

    expect($mark)->not->toBe('');

    // Deep yellow. A bright one is a pale dot that a sunlit sky swallows whole.
    expect($mark)->toContain('background: #ca8a04');
    expect($mark)->not->toContain('#facc15');

    // White icon, because once the yellow is this deep there is no contrast
    // left for a dark one.
    expect($mark)->toContain('color: #fff');

    // And a white ring, which is what separates the mark from the picture.
    expect($mark)->toMatch('/box-shadow:.*255,\s*255,\s*255/s');
});

test('the guard warning button lights up in the same deep yellow', function () {
    $css = file_get_contents(resource_path('css/admin_main.css'));

    preg_match('/\.frame-flag-btn\.is-on \{[^}]*\}/', $css, $m);
    $on = $m[0] ?? '';

    expect($on)->toContain('background: #ca8a04');
    expect($on)->toContain('color: #fff');
});


// The MOBILE TABLE's markup, with the poller's <script> lifted out for the
// same reason renderedTiles does.
//
// A phone is shown this table instead of the gallery, so a warning that
// appears only on the tiles is a warning nobody on a phone can see.
function renderedMobileTable(string $html): string
{
    $html = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html);

    return preg_match('#<table class="data-table frame-mobile-table">.*?</table>#s', $html, $m)
        ? $m[0]
        : '';
}

test('a warning is visible in the admin mobile table, which is what a phone gets', function () {
    makeFrame(['flagged_at' => now(), 'flagged_by' => 'Juan Dela Cruz']);

    $table = renderedMobileTable(
        $this->actingAs(makeAdmin(), 'admin')
            ->get(route('admin.captured_frames'))->assertOk()->getContent()
    );

    expect($table)->not->toBe('');
    expect($table)->toContain('frame-flag-inline');
    expect($table)->toContain('fa-triangle-exclamation');
    expect($table)->toContain('Juan Dela Cruz');

    // The mark and nothing else. A tinted row was tried and dropped: the icon
    // is the warning, and a row behind a colour wash only makes the list harder to read.
    expect($table)->not->toContain('is-flagged');
});

test('a warning is visible in the guard mobile table too', function () {
    makeFrame(['flagged_at' => now(), 'flagged_by' => 'Juan Dela Cruz']);

    $table = renderedMobileTable(
        $this->actingAs(makeGuard(), 'guard')
            ->get(route('guard.frames'))->assertOk()->getContent()
    );

    expect($table)->not->toBe('');
    expect($table)->toContain('frame-flag-inline');
    expect($table)->toContain('fa-triangle-exclamation');
    expect($table)->not->toContain('is-flagged');
});

test('an unflagged frame is left unmarked in the mobile table', function () {
    makeFrame();

    $adminTable = renderedMobileTable(
        $this->actingAs(makeAdmin(), 'admin')
            ->get(route('admin.captured_frames'))->assertOk()->getContent()
    );
    $guardTable = renderedMobileTable(
        $this->actingAs(makeGuard(), 'guard')
            ->get(route('guard.frames'))->assertOk()->getContent()
    );

    expect($adminTable)->not->toContain('frame-flag-inline');
    expect($adminTable)->not->toContain('is-flagged');
    expect($guardTable)->not->toContain('frame-flag-inline');
    expect($guardTable)->not->toContain('is-flagged');
});

test('the poller rebuilds the warning back into the mobile table', function () {
    makeFrame();

    $pages = [
        $this->actingAs(makeAdmin(), 'admin')
            ->get(route('admin.captured_frames'))->assertOk()->getContent(),
        $this->actingAs(makeGuard(), 'guard')
            ->get(route('guard.frames'))->assertOk()->getContent(),
    ];

    foreach ($pages as $html) {
        // A row the poller rebuilds replaces the server's markup wholesale, so
        // a mark that lived only in the server-rendered table would vanish the
        // first time the list refreshed — on a phone, permanently and silently.
        expect($html)->toContain('function warnMark(f)');
        expect($html)->toContain('warnMark(f)');
        expect($html)->toContain("tr.setAttribute('data-frame-id', f.id)");
    }
});

test('the poll payload carries the warning the mobile table needs', function () {
    $frame = makeFrame(['flagged_at' => now(), 'flagged_by' => 'Juan Dela Cruz']);

    $admin = $this->actingAs(makeAdmin(), 'admin')
        ->getJson(route('admin.captured_frames.poll', ['full' => 1]))
        ->assertOk()->json('frames.0');

    expect($admin['flagged'])->toBeTrue()
        ->and($admin['flagged_by'])->toBe('Juan Dela Cruz')
        ->and($admin['flagged_at'])->not->toBeNull();

    $guard = $this->actingAs(makeGuard(), 'guard')
        ->getJson(route('guard.frames.poll', ['full' => 1]))
        ->assertOk()->json('frames.0');

    expect($guard['flagged'])->toBeTrue();
});

// ---- the list must catch up with the warning ----

test('raising a warning repaints the row a phone is shown, not just the tile', function () {
    makeFrame(['flagged_at' => now(), 'flagged_by' => 'Juan Dela Cruz']);

    $html = $this->actingAs(makeGuard(), 'guard')
        ->get(route('guard.frames'))->assertOk()->getContent();

    // Painting only the tile meant the guard tapped a warning on a phone and
    // the list in front of them did not move: the thing that changed was the
    // tile they never see. paintRowFlag is the other half.
    expect($html)->toContain('function paintRowFlag(');
    expect($html)->toMatch('/function paintTileFlag\([\s\S]*?paintRowFlag\(/');

    // And the rows have to be findable by id for that to work at all.
    expect($html)->toMatch('/frame-mobile-table[\s\S]*?data-frame-id=/');
});

test('closing the photo checks the list at once', function () {
    makeFrame();

    $html = $this->actingAs(makeGuard(), 'guard')
        ->get(route('guard.frames'))->assertOk()->getContent();

    // Polling pauses while a photo is open, so the moment it closes is the
    // first chance to notice what changed underneath it.
    expect($html)->toMatch('/function closeImgModal\(\)[\s\S]*?window\.pollFramesNow\(\)/');
    // And the poller has to be reachable to ask. On window, not declared
    // inside the closure: closeImgModal is top-level and could not see a
    // plain declaration there — that is a ReferenceError on the X tap and
    // nothing else.
    expect($html)->toContain('window.pollFramesNow = poll;');
});

test('the poller compares the warnings, not just which frames exist', function () {
    makeFrame();

    $html = $this->actingAs(makeGuard(), 'guard')
        ->get(route('guard.frames'))->assertOk()->getContent();

    // A warning changes no frame count, no newest id and no list of ids, so
    // the existing comparison was blind to it: a warning raised here — or by
    // another guard on another phone — would never reach this page.
    expect($html)->toContain('serverFlags');
    expect($html)->toContain('flagsChanged');

    // And it is applied straight away rather than behind a banner: the guard
    // who raised it is looking at that photo right now.
    expect($html)->toMatch('/if \(flagsChanged\)[\s\S]*?applyLiveUpdateGuard\(\)/');
});
