<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuel_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('excavator_id')->constrained()->cascadeOnDelete();
            $table->decimal('fuel_level', 8, 2);
            $table->string('status', 10);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('hour_meter')->nullable();
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['excavator_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_readings');
    }
};
