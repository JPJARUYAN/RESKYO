<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Chapter II 2.5.1.2: new reports stay visibly/audibly flagged until a
     * CDRRMO operator acknowledges (reviews) them.
     */
    public function up(): void
    {
        Schema::table('emergency_incidents', function (Blueprint $table) {
            $table->timestamp('acknowledged_at')->nullable()->after('verified_at');
            $table->foreignId('acknowledged_by')
                ->nullable()
                ->after('acknowledged_at')
                ->constrained('users')
                ->nullOnDelete();

            $table->index(['status', 'acknowledged_at']);
        });
    }

    public function down(): void
    {
        Schema::table('emergency_incidents', function (Blueprint $table) {
            $table->dropForeign(['acknowledged_by']);
            $table->dropIndex(['status', 'acknowledged_at']);
            $table->dropColumn(['acknowledged_at', 'acknowledged_by']);
        });
    }
};
