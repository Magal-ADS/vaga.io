<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shirt_sizes', function (Blueprint $table): void {
            $table->string('category', 20)->default('adulto');
        });
    }

    public function down(): void
    {
        Schema::table('shirt_sizes', function (Blueprint $table): void {
            $table->dropColumn('category');
        });
    }
};
