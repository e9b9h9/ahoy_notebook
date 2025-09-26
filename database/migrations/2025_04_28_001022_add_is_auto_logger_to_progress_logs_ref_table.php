<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('progress_logs_ref', function (Blueprint $table) {
            $table->boolean('is_auto_logger')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('progress_logs_ref', function (Blueprint $table) {
            $table->dropColumn('is_auto_logger');
        });
    }
};
