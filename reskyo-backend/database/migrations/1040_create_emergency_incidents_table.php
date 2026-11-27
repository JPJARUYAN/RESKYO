<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emergency_incidents', function (Blueprint $table) {
            $table->id();
            $table->uuid('client_reference')->nullable()->unique()->comment('Client-generated ID for offline deduplication');
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('incident_type_id')->constrained('incident_types');
            $table->foreignId('barangay_id')->nullable()->constrained('barangays')->nullOnDelete();
            $table->text('description');
            $table->string('photo')->nullable();
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            // Resident-facing status vocabulary (Chapter II 2.8.4)
            $table->string('status')->default('pending_verification'); // pending_verification | dispatched | ongoing | resolved
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('reported_at')->useCurrent();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        // MariaDB spatial column + index (Blueprint has no POINT helper).
        DB::statement('ALTER TABLE emergency_incidents ADD COLUMN location POINT NOT NULL COMMENT "Spatial point derived from latitude/longitude" AFTER longitude');
        DB::statement('ALTER TABLE emergency_incidents ADD SPATIAL INDEX emergency_incidents_location_spatialindex (location)');
    }

    public function down(): void
    {
        Schema::dropIfExists('emergency_incidents');
    }
};
