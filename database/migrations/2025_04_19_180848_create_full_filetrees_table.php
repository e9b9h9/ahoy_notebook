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
        Schema::create('full_filetrees', function (Blueprint $table) {
            $table->id();
            $table->json('filetree')->comment('Full file tree structure in JSON format');
            $table->unsignedBigInteger('project_folder_id');
            $table->timestamps();
            
            // Add foreign key constraint
            $table->foreign('project_folder_id')
                  ->references('id')
                  ->on('project_folders')
                  ->onDelete('cascade');
                  
            // Removed unique constraint to allow multiple file trees per project folder
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('full_filetrees');
    }
};
