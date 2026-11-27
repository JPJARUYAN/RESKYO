<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incident_agency_supports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained('emergency_incidents')->cascadeOnDelete();
            $table->foreignId('partner_agency_id')->constrained('partner_agencies')->cascadeOnDelete();
            $table->string('support_type')->nullable()->comment('e.g. medical, fire suppression, evacuation');
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            $table->unique(['incident_id', 'partner_agency_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_agency_supports');
    }
};
