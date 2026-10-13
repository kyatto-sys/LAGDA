<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// MIGRATION: lets a guard raise a WARNING on a captured frame.
//
// WHY: the camera photographs every vehicle that passes the gate, and a
// guard looking at the wall of photos is the one who can tell which of them
// is worth a second look. Before this the guard had no way to say so — the
// frames page was view-only, so a caught violation and an ordinary pass
// looked exactly alike and the admin had no idea which photo the guard had
// stopped on.
//
// The warning is only ever set from the guard panel. The admin sees it as an
// icon beside the picture: who raised it and when. It marks a photo for
// review — it does not change the student's record, and the guard can take
// it back off again if it was raised by mistake.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('captured_frames', function (Blueprint $table) {
            // NULL means no warning. A timestamp (rather than a boolean) so
            // the admin can see WHEN it was raised, not just that it was.
            $table->timestamp('flagged_at')->nullable()->after('captured_time');

            // The guard who raised it, by name. Stored as text rather than a
            // user id because the frames are cleaned up on a schedule and a
            // dangling id would outlive the account it points at.
            $table->string('flagged_by')->nullable()->after('flagged_at');
        });
    }

    public function down(): void
    {
        Schema::table('captured_frames', function (Blueprint $table) {
            $table->dropColumn(['flagged_at', 'flagged_by']);
        });
    }
};
