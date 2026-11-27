<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Chapter II 2.2.2.3 / 2.5.3.1: volunteers must be CDRRMO-approved before
     * they can perform responder functions. New profiles now start pending.
     *
     * Existing approved/revoked rows are left untouched; only the column
     * default changes for profiles created from now on.
     */
    public function up(): void
    {
        Schema::table('volunteer_responders', function (Blueprint $table) {
            $table->boolean('is_approved')->default(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('volunteer_responders', function (Blueprint $table) {
            $table->boolean('is_approved')->default(true)->change();
        });
    }
};
