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
            $table->boolean('start_stop')->nullable()->after('file_refactor_id')
                  ->comment('For action lifecycle: 1 = start, 0 = stop, NULL = one-time log');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('progress_logs_ref', function (Blueprint $table) {
            $table->dropColumn('start_stop');
        });
    }
}; 