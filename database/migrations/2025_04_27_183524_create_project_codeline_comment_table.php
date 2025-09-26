<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProjectCodelineCommentTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('project_codeline_comment', function (Blueprint $table) {
            $table->id(); // Auto-incrementing ID for the table
            $table->foreignId('codeline_id')->constrained('codelines')->onDelete('cascade'); // Foreign key to codelines table
            $table->foreignId('project_folder_id')->constrained('project_folders')->onDelete('cascade'); // Foreign key to projects table
            $table->foreignId('file_id')->nullable()->constrained('files')->onDelete('set null'); // Foreign key to files table, nullable
            $table->text('comment'); // Text field for the comment
            $table->timestamps(); // Timestamps for created_at and updated_at
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('project_codeline_comment');
    }
}
