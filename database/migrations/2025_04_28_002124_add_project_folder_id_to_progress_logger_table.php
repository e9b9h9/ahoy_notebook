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
            $table->foreignId('project_folder_id')->nullable()->constrained('project_folders')->onDelete('set null');
						$table->foreignId('action_id')->nullable()->constrained('actions')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('progress_logs_ref', function (Blueprint $table) {
            $table->dropForeign(['project_folder_id']);
						$table->dropForeign(['action_id']);
            $table->dropColumn('project_folder_id');
						$table->dropColumn('action_id');
        });
    }
};
