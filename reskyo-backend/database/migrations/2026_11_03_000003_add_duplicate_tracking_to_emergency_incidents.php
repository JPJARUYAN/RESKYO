<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chapter II 2.5.1.9: when several people report the same emergency the
 * CDRRMO must be able to fold the extra reports into one incident. A merged
 * report keeps its own record (linked through duplicate_of_id) but gains the
 * "duplicate" status so it leaves the active queue. Dismissals remember that
 * an operator already decided two reports are NOT the same incident, so the
 * suggestion does not keep reappearing.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emergency_incidents', function (Blueprint $table) {
            $table->foreignId('duplicate_of_id')
                ->nullable()
                ->after('acknowledged_by')
                ->constrained('emergency_incidents')
                ->nullOnDelete();

            $table->index(['duplicate_of_id', 'status']);
        });

        Schema::create('incident_duplicate_dismissals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained('emergency_incidents')->cascadeOnDelete();
            $table->foreignId('duplicate_incident_id')->constrained('emergency_incidents')->cascadeOnDelete();
            $table->foreignId('dismissed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['incident_id', 'duplicate_incident_id'], 'incident_duplicate_dismissals_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_duplicate_dismissals');

        Schema::table('emergency_incidents', function (Blueprint $table) {
            $table->dropForeign(['duplicate_of_id']);
            $table->dropIndex(['duplicate_of_id', 'status']);
            $table->dropColumn('duplicate_of_id');
        });
    }
};
