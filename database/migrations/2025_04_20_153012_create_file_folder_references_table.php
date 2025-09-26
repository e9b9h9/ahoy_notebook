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
        Schema::create('file_folder_references', function (Blueprint $table) {
            $table->id();
            $table->string('path')->comment('Path to the file or folder');
            $table->string('name')->comment('Name of the file or folder');
            $table->text('description')->nullable()->comment('Description or notes about the file/folder');
            $table->boolean('editing')->default(false)->comment('Whether the file is currently being edited');
            $table->timestamps();
            
            // Add index for faster lookups
            $table->index('path');
            $table->index('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('file_folder_references');
    }
};
