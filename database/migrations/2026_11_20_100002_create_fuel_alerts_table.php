<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuel_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('excavator_id')->constrained()->cascadeOnDelete();
            $table->string('alert_type', 30)->default('FUEL_THEFT');
            $table->string('severity', 20)->default('critical');
            $table->string('status', 20)->default('open')->index();
            $table->decimal('fuel_before', 8, 2);
            $table->decimal('fuel_after', 8, 2);
            $table->decimal('drop_liters', 8, 2);
            $table->string('engine_status', 10)->default('OFF');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamp('detected_at')->index();
            $table->timestamp('resolved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_alerts');
    }
};
