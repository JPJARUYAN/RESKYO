<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chapter II 2.5.1.3 / 2.5.1.16: every report records how it reached the
 * CDRRMO. App reports keep their client reference, SMS reports keep the
 * gateway message id so a retried webhook never creates a second incident.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emergency_incidents', function (Blueprint $table) {
            $table->string('source')->default('app')->after('photo');
            $table->string('source_reference')->nullable()->after('source');
            $table->index('source');
            $table->index('source_reference');
        });
    }

    public function down(): void
    {
        Schema::table('emergency_incidents', function (Blueprint $table) {
            $table->dropIndex(['source']);
            $table->dropIndex(['source_reference']);
            $table->dropColumn(['source', 'source_reference']);
        });
    }
};
