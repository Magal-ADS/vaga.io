<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table): void {
            $table->string('previous_retreat_name')->nullable();
            $table->timestamp('guardians_accepted_at')->nullable();
            $table->ipAddress('guardians_acceptance_ip')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table): void {
            $table->dropColumn(['previous_retreat_name', 'guardians_accepted_at', 'guardians_acceptance_ip']);
        });
    }
};
