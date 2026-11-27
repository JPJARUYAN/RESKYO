<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('volunteer_responders', function (Blueprint $table) {
            $table->string('organization')->nullable()->after('phone');
        });

        DB::table('volunteer_responders')
            ->where('availability_status', 'on_shift')
            ->update(['availability_status' => 'currently_responding']);

        DB::table('volunteer_responders')
            ->where('availability_status', 'offline')
            ->update(['availability_status' => 'unavailable']);
    }

    public function down(): void
    {
        DB::table('volunteer_responders')
            ->where('availability_status', 'currently_responding')
            ->update(['availability_status' => 'on_shift']);

        DB::table('volunteer_responders')
            ->where('availability_status', 'unavailable')
            ->update(['availability_status' => 'offline']);

        Schema::table('volunteer_responders', function (Blueprint $table) {
            $table->dropColumn('organization');
        });
    }
};
