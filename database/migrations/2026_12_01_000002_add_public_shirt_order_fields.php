<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shirt_orders', function (Blueprint $table): void {
            $table->string('tracking_code', 12)->nullable()->unique();
            $table->timestamp('privacy_accepted_at')->nullable();
            $table->ipAddress('privacy_acceptance_ip')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('shirt_orders', function (Blueprint $table): void {
            $table->dropColumn(['tracking_code', 'privacy_accepted_at', 'privacy_acceptance_ip']);
        });
    }
};
