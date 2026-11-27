<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Chapter II 2.5.1.12: responders can be grouped into one vehicle marker on
     * the live map. A vehicle is an optional grouping entity; unassigned
     * responders are still clustered by proximity in the GeoJSON feed.
     */
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('plate_number')->nullable()->unique();
            $table->string('organization')->nullable();
            $table->unsignedTinyInteger('capacity')->default(4);
            $table->foreignId('assigned_barangay_id')->nullable()->constrained('barangays')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('volunteer_responders', function (Blueprint $table) {
            $table->foreignId('vehicle_id')
                ->nullable()
                ->after('responder_kind')
                ->constrained('vehicles')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('volunteer_responders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vehicle_id');
        });

        Schema::dropIfExists('vehicles');
    }
};
