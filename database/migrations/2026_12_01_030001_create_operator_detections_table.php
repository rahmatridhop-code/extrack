<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operator_detections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('excavator_id')->constrained()->cascadeOnDelete();
            $table->decimal('seat_weight_kg', 6, 2)->nullable();
            $table->boolean('vision_detected')->nullable();
            $table->decimal('vision_confidence', 5, 4)->nullable();
            $table->boolean('operator_present')->nullable()->index();
            $table->string('sensor_agreement', 20)->default('none');
            $table->smallInteger('lora_rssi')->nullable();
            $table->decimal('lora_snr', 5, 2)->nullable();
            $table->string('gateway_id', 64)->nullable();
            $table->timestamp('recorded_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operator_detections');
    }
};
