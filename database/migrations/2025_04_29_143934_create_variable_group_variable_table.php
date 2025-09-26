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
        Schema::create('variable_group_variable', function (Blueprint $table) {
            $table->id();
						$table->foreignId('variable_group_id')->constrained('variable_groups');
						$table->foreignId('variable_id')->constrained('variables');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('variable_group_variable');
    }
};
