<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->boolean('requires_photo_current')->default(true);
            $table->boolean('requires_photo_childhood')->default(true);
            $table->boolean('requires_photo_family')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->dropColumn(['requires_photo_current', 'requires_photo_childhood', 'requires_photo_family']);
        });
    }
};
