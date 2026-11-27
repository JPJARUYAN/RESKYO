<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emergency_incidents', function (Blueprint $table) {
            $table->foreignId('prone_area_id')->nullable()->after('barangay_id')->constrained('prone_areas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('emergency_incidents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('prone_area_id');
        });
    }
};
