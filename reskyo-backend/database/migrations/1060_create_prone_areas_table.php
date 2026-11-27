<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prone_areas', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('barangay_id')->nullable()->constrained('barangays')->nullOnDelete();
            $table->foreignId('incident_type_id')->constrained('incident_types');
            $table->text('description')->nullable();
            $table->json('polygon');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prone_areas');
    }
};
