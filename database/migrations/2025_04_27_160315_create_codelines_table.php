<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCodelinesTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('codelines', function (Blueprint $table) {
            $table->id();
            $table->text('line_of_code'); // the actual line of code
            $table->text('comment')->nullable(); // optional comment
            $table->foreignId('language_id')->constrained('languages')->onDelete('cascade'); // link to languages table
            $table->timestamps(); // created_at and updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('codelines');
    }
}
