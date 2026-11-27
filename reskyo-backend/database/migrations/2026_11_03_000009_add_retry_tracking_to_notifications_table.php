<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Chapter II 2.5.1.10: SMS is the fallback channel, so a transient provider
     * outage must not silently drop an emergency message. Delivery attempts are
     * retried with a backoff and, once exhausted, dead-lettered for review.
     */
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->unsignedTinyInteger('attempts')->default(0)->after('status');
            $table->text('last_error')->nullable()->after('attempts');
            $table->timestamp('next_retry_at')->nullable()->after('last_error');
            $table->timestamp('dead_lettered_at')->nullable()->after('next_retry_at');

            $table->index(['status', 'next_retry_at']);
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex(['status', 'next_retry_at']);
            $table->dropColumn(['attempts', 'last_error', 'next_retry_at', 'dead_lettered_at']);
        });
    }
};
