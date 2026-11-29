<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Event;
use App\Models\Sponsor;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Sponsor> */
class SponsorFactory extends Factory
{
    protected $model = Sponsor::class;

    public function definition(): array
    {
        return [
            'organization_id' => app(TenantContext::class)->id(),
            'event_id' => Event::factory(),
            'name' => fake()->company(),
            'phone' => fake()->numerify('119########'),
            'amount' => fake()->numberBetween(100, 500),
            'payment_method' => PaymentMethod::Pix,
            'paid_at' => now(),
            'authorizes_publicity' => true,
        ];
    }
}
