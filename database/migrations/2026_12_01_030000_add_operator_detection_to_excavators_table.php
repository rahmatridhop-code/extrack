<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('excavators', function (Blueprint $table) {
            $table->decimal('seat_weight_kg', 6, 2)->nullable()->after('fuel_capacity');
            $table->boolean('operator_detected')->nullable()->after('seat_weight_kg');
            $table->decimal('vision_confidence', 5, 4)->nullable()->after('operator_detected');
            $table->timestamp('operator_detected_at')->nullable()->after('last_telemetry_at');
            $table->smallInteger('last_lora_rssi')->nullable()->after('operator_detected_at');
            $table->string('last_gateway_id', 64)->nullable()->after('last_lora_rssi');
        });
    }

    public function down(): void
    {
        Schema::table('excavators', function (Blueprint $table) {
            $table->dropColumn([
                'seat_weight_kg',
                'operator_detected',
                'vision_confidence',
                'operator_detected_at',
                'last_lora_rssi',
                'last_gateway_id',
            ]);
        });
    }
};
