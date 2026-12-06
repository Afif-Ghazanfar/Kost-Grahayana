<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('gateway_invoice', 64)->nullable()->after('method')->index();
            $table->string('gateway_url', 500)->nullable()->after('gateway_invoice');
            $table->timestamp('gateway_expired_at')->nullable()->after('gateway_url');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['gateway_invoice']);
            $table->dropColumn(['gateway_invoice', 'gateway_url', 'gateway_expired_at']);
        });
    }
};
