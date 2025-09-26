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
        Schema::table('progress_times_ref', function (Blueprint $table) {
            $table->foreignId('progress_log_ref_id')->nullable()->constrained('progress_logs_ref')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('progress_times_ref', function (Blueprint $table) {
            $table->dropForeign(['progress_log_ref_id']);
            $table->dropColumn('progress_log_ref_id');
        });
    }
};
