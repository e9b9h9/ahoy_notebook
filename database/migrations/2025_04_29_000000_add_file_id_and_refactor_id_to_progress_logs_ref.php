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
            $table->foreignId('file_id')->nullable()->after('progress_log')
                  ->constrained('files')->onDelete('set null')
                  ->comment('Reference to file (for deleted or updated files)');
                  
            $table->foreignId('file_refactor_id')->nullable()->after('file_id')
                  ->constrained('file_refactors')->onDelete('set null')
                  ->comment('Reference to file_refactors table (for refactored files)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('progress_logs_ref', function (Blueprint $table) {
            $table->dropForeign(['file_id']);
            $table->dropForeign(['file_refactor_id']);
            $table->dropColumn(['file_id', 'file_refactor_id']);
        });
    }
}; 