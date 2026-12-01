<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chapter III 3.2.2 — responder guidance notes.
 *
 * The AI assessment already produces the duty officer's summary. Responders
 * receive an extra, shorter note aimed at the scene itself (hazards, access,
 * what to confirm on arrival). It is stored separately so the checklist stays
 * purely rule based and the mobile app can show both without mixing them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emergency_incidents', function (Blueprint $table) {
            $table->text('ai_responder_notes')->nullable()->after('ai_summary');
        });
    }

    public function down(): void
    {
        Schema::table('emergency_incidents', function (Blueprint $table) {
            $table->dropColumn('ai_responder_notes');
        });
    }
};
