<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * This migration adds metadata to the migrations table
     * as a table comment instead of adding a column
     */
    public function up(): void
    {
        // First check if the migrations table exists
        if (Schema::hasTable('migrations')) {
            // Add table comment as metadata
            // MySQL specific syntax for adding table comment
            DB::statement("ALTER TABLE migrations COMMENT = 'logging artisan migrate'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Check if the migrations table exists
        if (Schema::hasTable('migrations')) {
            // Remove the table comment
            DB::statement("ALTER TABLE migrations COMMENT = ''");
        }
    }
}; 