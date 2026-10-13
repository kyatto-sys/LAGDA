<?php

// MIGRATION: denied_entries — students who were refused at the gate.
//
// A scan that was refused used to leave nothing behind at all: the guard saw
// DENIED, the kiosk saw DENIED, and the server never heard about it. So a
// student turned away every morning for a month, and an admin looking at the
// flagged entries page, saw a clean sheet.
//
// These rows are NOT entry records. A student who was refused did not enter,
// and putting them in entry_records would report entries that did not happen —
// the guard's records page, the CSV exports and the daily counts would all be
// quietly wrong.
//
// They are not in entry_logs either, and that is not tidiness, it is the whole
// point. recentScan() reads entry_logs to answer the YOLO camera: it finds a
// recent unconsumed scan and replies scanned: true, which tells the camera this
// vehicle was legitimately scanned and must NOT be reported as a violation. A
// refused scan sitting in entry_logs would be found by that query, the camera
// would be told the student had passed, and a vehicle that was turned away for
// an expired sticker or a coding day would be waved through the gate with no
// violation raised at all.
//
// So refusals get their own table, and nothing in the entry pipeline can see
// them by accident.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('denied_entries', function (Blueprint $table) {
            $table->id();

            // Who tried to come in. sr_code rather than user_id: a student may
            // have been deleted by the time an admin reads this, and the code
            // on the sticker is what was actually scanned.
            $table->string('sr_code')->index();
            $table->string('full_name');
            $table->string('department')->nullable();
            $table->string('vehicle_type')->nullable();
            $table->string('sticker_no')->nullable();

            // Why the gate said no: 'Expired account', 'Expired sticker' or
            // 'Coding day'. A plain string, like entry_logs.flag_reason, so
            // an admin reads words rather than a code.
            $table->string('flag_reason')->index();

            // When the attempt was made. Separate from created_at so the time
            // of the attempt is never mistaken for the time the row was
            // written — an offline batch arriving at 3am carries its own times.
            $table->timestamp('denied_at')->index();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('denied_entries');
    }
};