<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * This migration creates a table to store diagram layouts
     * so we can save positions of nodes in various diagrams
     */
    public function up(): void
    {
        Schema::create('json_layouts', function (Blueprint $table) {
            $table->id();
            // Page/view identifier (e.g., 'DatabaseSchema')
            $table->string('page_id');
            // Name of the layout (e.g., 'Default', 'Custom Layout 1')
            $table->string('name')->default('Default');
            // Type of layout ('default' or 'custom')
            $table->string('layout_type')->default('default');
            // Node positions and other layout data stored as JSON
            $table->json('layout_data');
            // When the layout was last updated
            $table->timestamps();
            
            // Make the combination of page_id and name uniques
            $table->unique(['page_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('json_layouts');
    }
}; 