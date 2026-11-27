<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispatches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained('emergency_incidents')->cascadeOnDelete();
            $table->foreignId('volunteer_responder_id')->constrained('volunteer_responders')->cascadeOnDelete();
            // Assignment lifecycle + responder-facing status vocabulary (Chapter II 2.7.8)
            // assigned | accepted | declined | en_route | arrived_on_scene | operation_ongoing | incident_completed
            $table->string('status')->default('assigned');
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->unique(['incident_id', 'volunteer_responder_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispatches');
    }
};
