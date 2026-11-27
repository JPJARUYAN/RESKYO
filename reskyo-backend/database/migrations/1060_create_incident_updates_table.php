<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incident_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained('emergency_incidents')->cascadeOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_role')->nullable()->comment('resident | volunteer_responder | cdrrmo_personnel | system');
            // report_submitted | incident_verified | dispatched | dispatch_accepted | dispatch_declined |
            // en_route | arrived_on_scene | operation_ongoing | incident_completed | incident_resolved | note
            $table->string('event_type');
            $table->text('message')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['incident_id', 'created_at']);
            $table->index('event_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_updates');
    }
};
