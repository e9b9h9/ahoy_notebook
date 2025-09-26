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
            $table->text('progress_log')->nullable()->after('note_id')->comment('Progress log text');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('progress_logs_ref', function (Blueprint $table) {
            $table->dropColumn('progress_log');
        });
    }
};
