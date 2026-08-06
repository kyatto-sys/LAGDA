<?php

// MIGRATION: captured_frames table — ang mga larawan ng LAGDA-YOLO camera.
// Dito naka-save ang image_path (kung nasaan ang file sa storage),
// kung saang camera galing, at kailan ito nakuha.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('captured_frames', function (Blueprint $table) {
            $table->id();
            $table->string('camera_name')->nullable();
            $table->string('image_path')->nullable();
            $table->date('captured_date')->nullable();
            $table->time('captured_time')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('captured_frames');
    }
};
