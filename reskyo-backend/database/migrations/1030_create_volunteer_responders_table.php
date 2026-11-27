<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('volunteer_responders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('phone');
            $table->json('skills')->nullable()->comment('e.g. first aid, fire suppression, search and rescue');
            $table->string('availability_status')->default('available'); // available | on_shift | offline
            $table->foreignId('assigned_barangay_id')->nullable()->constrained('barangays')->nullOnDelete();
            $table->decimal('current_latitude', 10, 8)->nullable();
            $table->decimal('current_longitude', 11, 8)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('volunteer_responders');
    }
};
