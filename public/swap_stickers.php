<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$fourth = \App\Models\User::where('sr_code', '27-00005')->first();
$fifth  = \App\Models\User::where('sr_code', '27-00004')->first();

$results = [];
if ($fourth) {
    $v = \App\Models\Vehicle::where('user_id', $fourth->id)->first();
    if ($v) { $v->update(['sticker_number' => 'S26-027']); }
    $fourth->update(['sticker_no' => 'S26-027']);
    $results[] = "Fourth (sr=27-00005): sticker → S26-027";
} else {
    $results[] = "Fourth (sr=27-00005): NOT FOUND";
}

if ($fifth) {
    $v = \App\Models\Vehicle::where('user_id', $fifth->id)->first();
    if ($v) { $v->update(['sticker_number' => 'S26-028']); }
    $fifth->update(['sticker_no' => 'S26-028']);
    $results[] = "Fifth (sr=27-00004): sticker → S26-028";
} else {
    $results[] = "Fifth (sr=27-00004): NOT FOUND";
}

echo implode("\n", $results) . "\n";
