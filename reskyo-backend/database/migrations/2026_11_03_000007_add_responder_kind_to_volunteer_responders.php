<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Chapter II 2.5.1: CDRRMO may dispatch its own official responders as well
     * as community volunteers. Both share the same profile/location pipeline,
     * so the profile row records which kind of responder it represents.
     */
    public function up(): void
    {
        Schema::table('volunteer_responders', function (Blueprint $table) {
            $table->string('responder_kind')
                ->default('volunteer')
                ->after('user_id')
                ->comment('volunteer | cdrrmo');
        });
    }

    public function down(): void
    {
        Schema::table('volunteer_responders', function (Blueprint $table) {
            $table->dropColumn('responder_kind');
        });
    }
};
