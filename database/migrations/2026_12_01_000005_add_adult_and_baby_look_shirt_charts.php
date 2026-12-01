<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->string('shirt_size_chart_adult_path')->nullable();
            $table->string('shirt_size_chart_baby_look_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->dropColumn(['shirt_size_chart_adult_path', 'shirt_size_chart_baby_look_path']);
        });
    }
};
