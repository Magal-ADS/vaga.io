<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->text('description');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('location');
            $table->unsignedTinyInteger('minimum_age')->default(0);
            $table->decimal('registration_price', 10, 2);
            $table->decimal('shirt_price', 10, 2)->nullable();
            $table->boolean('shirt_enabled')->default(false);
            $table->string('banner_path')->nullable();
            $table->json('schedule')->nullable();
            $table->json('payment_methods')->nullable();
            $table->string('whatsapp_group_url')->nullable();
            $table->string('status')->default('draft');
            $table->boolean('registrations_open')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['organization_id', 'slug']);
            $table->unique(['organization_id', 'id']);
            $table->index(['organization_id', 'status', 'starts_on']);
        });

        Schema::create('event_payment_windows', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('label');
            $table->boolean('confirmed')->default(true);
            $table->timestamps();
            $table->index(['organization_id', 'event_id', 'starts_on']);
            $table->foreign(['organization_id', 'event_id'])->references(['organization_id', 'id'])->on('events')->cascadeOnDelete();
        });

        Schema::create('registrations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('tracking_code')->unique();
            $table->string('full_name');
            $table->date('birth_date');
            $table->string('phone', 30);
            $table->text('address');
            $table->string('guardian_one_name')->nullable();
            $table->string('guardian_one_phone', 30)->nullable();
            $table->string('guardian_two_name')->nullable();
            $table->string('guardian_two_phone', 30)->nullable();
            $table->text('allergy')->nullable();
            $table->text('dietary_restriction')->nullable();
            $table->string('sport')->nullable();
            $table->boolean('likes_dancing')->default(false);
            $table->boolean('likes_games')->default(false);
            $table->string('instrument')->nullable();
            $table->boolean('sings')->default(false);
            $table->boolean('dances')->default(false);
            $table->string('talent')->nullable();
            $table->boolean('previous_retreat')->default(false);
            $table->string('ministry')->nullable();
            $table->boolean('authorizes_image')->default(false);
            $table->boolean('guardians_consent')->default(false);
            $table->timestamp('privacy_accepted_at');
            $table->ipAddress('privacy_acceptance_ip');
            $table->boolean('joined_group')->default(false);
            $table->string('status')->default('pending');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['organization_id', 'event_id', 'status']);
            $table->index(['organization_id', 'full_name']);
            $table->index(['organization_id', 'phone']);
            $table->unique(['organization_id', 'id']);
            $table->foreign(['organization_id', 'event_id'])->references(['organization_id', 'id'])->on('events')->cascadeOnDelete();
        });

        Schema::create('registration_photos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('registration_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('path');
            $table->string('disk')->default('local');
            $table->timestamps();
            $table->index(['organization_id', 'registration_id', 'type']);
            $table->foreign(['organization_id', 'registration_id'])->references(['organization_id', 'id'])->on('registrations')->cascadeOnDelete();
        });

        Schema::create('shirt_sizes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('label', 20);
            $table->unsignedSmallInteger('sort_order');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['organization_id', 'label']);
            $table->unique(['organization_id', 'id']);
        });

        Schema::create('shirt_orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('registration_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('shirt_size_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('phone', 30);
            $table->string('model');
            $table->unsignedSmallInteger('quantity');
            $table->decimal('total_amount', 10, 2);
            $table->string('payment_status')->default('unpaid');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['organization_id', 'event_id', 'payment_status']);
            $table->unique(['organization_id', 'id']);
            $table->foreign(['organization_id', 'event_id'])->references(['organization_id', 'id'])->on('events')->cascadeOnDelete();
            $table->foreign(['organization_id', 'shirt_size_id'])->references(['organization_id', 'id'])->on('shirt_sizes')->restrictOnDelete();
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->morphs('payable');
            $table->string('type');
            $table->decimal('amount', 10, 2);
            $table->string('method')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('status')->default('unpaid');
            $table->string('receipt_path')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['organization_id', 'status', 'type']);
        });

        Schema::create('exemptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('registration_id')->constrained()->cascadeOnDelete();
            $table->text('reason');
            $table->foreignId('authorized_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('authorized_at');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['organization_id', 'registration_id']);
            $table->foreign(['organization_id', 'registration_id'])->references(['organization_id', 'id'])->on('registrations')->cascadeOnDelete();
            $table->foreign(['organization_id', 'authorized_by'])->references(['organization_id', 'id'])->on('users')->restrictOnDelete();
        });

        Schema::create('sponsors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 30);
            $table->decimal('amount', 10, 2);
            $table->string('payment_method')->nullable();
            $table->string('receipt_path')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->boolean('authorizes_publicity')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['organization_id', 'event_id']);
            $table->foreign(['organization_id', 'event_id'])->references(['organization_id', 'id'])->on('events')->cascadeOnDelete();
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->nullableMorphs('auditable');
            $table->string('action');
            $table->json('before_values')->nullable();
            $table->json('after_values')->nullable();
            $table->ipAddress('ip_address')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'sponsors', 'exemptions', 'payments', 'shirt_orders', 'shirt_sizes', 'registration_photos', 'registrations', 'event_payment_windows', 'events'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
