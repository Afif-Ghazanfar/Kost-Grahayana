<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenancies', function (Blueprint $table) {
            $table->timestamp('cancel_requested_at')->nullable()->after('status');
            $table->text('cancel_reason')->nullable()->after('cancel_requested_at');
            $table->text('cancel_note')->nullable()->after('cancel_reason');
            $table->timestamp('cancelled_at')->nullable()->after('cancel_note');
            $table->string('cancelled_by', 20)->nullable()->after('cancelled_at');
        });
    }

    public function down(): void
    {
        Schema::table('tenancies', function (Blueprint $table) {
            $table->dropColumn(['cancel_requested_at', 'cancel_reason', 'cancel_note', 'cancelled_at', 'cancelled_by']);
        });
    }
};
