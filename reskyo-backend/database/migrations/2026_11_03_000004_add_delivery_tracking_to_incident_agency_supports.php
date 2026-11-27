<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chapter II 2.10.2: external-support requests are delivered by SMS (and the
 * delivery attempt is auditable). Tracking the linked notification lets the
 * dashboard show whether the partner agency was actually reached.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incident_agency_supports', function (Blueprint $table) {
            $table->foreignId('notification_id')
                ->nullable()
                ->after('notified_at')
                ->constrained('notifications')
                ->nullOnDelete();

            $table->string('delivery_status')->default('queued')->after('notification_id');
            $table->text('delivery_error')->nullable()->after('delivery_status');
        });
    }

    public function down(): void
    {
        Schema::table('incident_agency_supports', function (Blueprint $table) {
            $table->dropForeign(['notification_id']);
            $table->dropColumn(['notification_id', 'delivery_status', 'delivery_error']);
        });
    }
};
