<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenancies', function (Blueprint $table) {
            $table->string('last_reminder_key', 40)->nullable()->after('cancelled_by');
            $table->timestamp('last_reminded_at')->nullable()->after('last_reminder_key');
        });
    }

    public function down(): void
    {
        Schema::table('tenancies', function (Blueprint $table) {
            $table->dropColumn(['last_reminder_key', 'last_reminded_at']);
        });
    }
};
