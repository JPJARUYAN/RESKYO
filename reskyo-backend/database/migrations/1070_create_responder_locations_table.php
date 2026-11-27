<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('responder_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('volunteer_responder_id')->constrained('volunteer_responders')->cascadeOnDelete();
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->timestamp('captured_at')->useCurrent();
            $table->timestamps();

            $table->index(['volunteer_responder_id', 'captured_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('responder_locations');
    }
};
