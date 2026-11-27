<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prone_areas', function (Blueprint $table) {
            $table->string('source')->default('hazard')->after('incident_type_id');
        });
    }

    public function down(): void
    {
        Schema::table('prone_areas', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
};
