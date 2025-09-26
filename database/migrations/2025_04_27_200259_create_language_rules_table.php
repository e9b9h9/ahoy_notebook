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
        Schema::create('language_rules', function (Blueprint $table) {
            $table->id();
						$table->foreignId('language_id')->constrained('languages')->onDelete('cascade');
						$table->string('extension')->nullable();
						$table->for('opening_tag')->nullable();
						$table->string('closing_tag')->nullable();					
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('language_rules');
    }
};
