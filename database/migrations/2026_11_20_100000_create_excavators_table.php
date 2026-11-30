<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('excavators', function (Blueprint $table) {
            $table->id();
            $table->string('unit_code')->unique();
            $table->string('name');
            $table->string('model');
            $table->string('area');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('package', 10)->index();
            $table->string('status', 10)->default('OFF')->index();
            $table->decimal('fuel_level', 8, 2)->default(0);
            $table->decimal('fuel_capacity', 8, 2)->default(200);
            $table->unsignedInteger('hour_meter')->default(0);
            $table->unsignedInteger('last_maintenance_hour')->default(0);
            $table->unsignedInteger('maintenance_interval_hour')->default(500);
            $table->timestamp('last_telemetry_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('excavators');
    }
};
