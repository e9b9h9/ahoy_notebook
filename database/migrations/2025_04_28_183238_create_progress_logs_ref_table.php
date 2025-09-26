<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProgressLogsRefTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('progress_logs_ref', function (Blueprint $table) {
            $table->id(); // Auto-incrementing ID for the table
            $table->foreignId('error_id')->nullable()->constrained('errors')->onDelete('set null'); // Nullable foreign key to errors table
            $table->foreignId('project_action_id')->nullable()->constrained('project_action')->onDelete('set null'); // Nullable foreign key to project_actions table
            $table->foreignId('note_id')->nullable()->constrained('notes')->onDelete('set null'); // Nullable foreign key to notes table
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
        Schema::dropIfExists('progress_logs_ref');
    }
}
