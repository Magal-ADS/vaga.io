<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->boolean('is_demo')->default(false);
        });

        Schema::table('registrations', function (Blueprint $table): void {
            $table->boolean('is_demo')->default(false);
        });

        DB::table('events')
            ->where('slug', 'retiro-de-carnaval-2027')
            ->where('title', 'Retiro de Carnaval 2027')
            ->update(['is_demo' => true]);

        DB::table('registrations')
            ->whereIn('event_id', DB::table('events')->where('is_demo', true)->select('id'))
            ->where('privacy_acceptance_ip', '127.0.0.1')
            ->update(['is_demo' => true]);
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table): void {
            $table->dropColumn('is_demo');
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->dropColumn('is_demo');
        });
    }
};
