<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCodelinesActionsRefTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('codelines_actions_ref', function (Blueprint $table) {
            $table->id(); // Auto-incrementing ID for the table
            $table->foreignId('codeline_id')->constrained('codelines')->onDelete('cascade'); // Foreign key for codelines table
            $table->foreignId('project_action_id')->constrained('project_action')->onDelete('cascade'); // Foreign key for project_actions table
            $table->foreignId('parent_ref_id')->nullable()->constrained('codelines_actions_ref')->onDelete('set null'); // Optional, replace 'some_table' with actual table name
            $table->integer('order'); // Order column
            $table->foreignId('file_id')->nullable()->constrained('files')->onDelete('set null'); // Foreign key for files table, nullable
            $table->boolean('version')->default(1); // Versioning column, defaults to 1 (can be 1 or 2)
            $table->timestamps(); // Timestamp columns for created_at and updated_at
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('codelines_actions_ref');
    }
}
