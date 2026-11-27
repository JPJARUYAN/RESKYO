<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chapter II 2.5.1.4 — AI Initial Assessment.
 *
 * The assessment is advisory only: it stores a preliminary classification,
 * extracted location text and urgency rating alongside the incident so the
 * CDRRMO can compare the suggestion with the reporter's own input before
 * verifying. It never changes the incident status or dispatches anyone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emergency_incidents', function (Blueprint $table) {
            $table->string('ai_status')->nullable()->after('duplicate_of_id');
            $table->string('ai_category')->nullable()->after('ai_status');
            $table->decimal('ai_confidence', 5, 2)->nullable()->after('ai_category');
            $table->string('ai_urgency')->nullable()->after('ai_confidence');
            $table->string('ai_extracted_location')->nullable()->after('ai_urgency');
            $table->text('ai_summary')->nullable()->after('ai_extracted_location');
            $table->string('ai_provider')->nullable()->after('ai_summary');
            $table->text('ai_error')->nullable()->after('ai_provider');
            $table->timestamp('ai_assessed_at')->nullable()->after('ai_error');
        });
    }

    public function down(): void
    {
        Schema::table('emergency_incidents', function (Blueprint $table) {
            $table->dropColumn([
                'ai_status',
                'ai_category',
                'ai_confidence',
                'ai_urgency',
                'ai_extracted_location',
                'ai_summary',
                'ai_provider',
                'ai_error',
                'ai_assessed_at',
            ]);
        });
    }
};
