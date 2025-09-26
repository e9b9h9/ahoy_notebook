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
        Schema::table('files', function (Blueprint $table) {
            $table->string('path')->nullable()->after('name');
            $table->unsignedBigInteger('project_folder_id')->nullable()->after('path');
            
            // Add foreign key constraint
            $table->foreign('project_folder_id')
                  ->references('id')
                  ->on('project_folders')
                  ->onDelete('set null');
                  
            // Add index for faster lookups
            $table->index('project_folder_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('files', function (Blueprint $table) {
            // Drop foreign key first
            $table->dropForeign(['project_folder_id']);
            
            // Drop columns
            $table->dropColumn(['path', 'project_folder_id']);
        });
    }
};
