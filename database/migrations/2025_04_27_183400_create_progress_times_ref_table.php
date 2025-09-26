<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProgressTimesRefTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('progress_times_ref', function (Blueprint $table) {
            $table->id(); // Auto-incrementing ID for the table
            $table->timestamp('time'); // Timestamp field to record the time of the log entry
            $table->text('progress_log'); // Descriptor for the log (e.g., "started action", "started error")
            $table->boolean('start_stop'); // Boolean to indicate if it's a start or stop action
            $table->integer('order'); // Integer for ordering logs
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
        Schema::dropIfExists('progress_times_ref');
    }
}
