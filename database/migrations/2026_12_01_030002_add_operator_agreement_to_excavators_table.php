<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('excavators', function (Blueprint $table) {
            $table->string('operator_agreement', 20)->nullable()->after('operator_detected');
        });
    }

    public function down(): void
    {
        Schema::table('excavators', function (Blueprint $table) {
            $table->dropColumn('operator_agreement');
        });
    }
};
