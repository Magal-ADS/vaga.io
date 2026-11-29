<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Enums\ShirtModel;
use App\Models\Event;
use App\Models\ShirtOrder;
use App\Models\ShirtSize;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ShirtOrder> */
class ShirtOrderFactory extends Factory
{
    protected $model = ShirtOrder::class;

    public function definition(): array
    {
        return [
            'organization_id' => app(TenantContext::class)->id(),
            'event_id' => Event::factory(),
            'registration_id' => null,
            'shirt_size_id' => ShirtSize::factory(),
            'name' => fake()->name(),
            'phone' => fake()->numerify('119########'),
            'model' => ShirtModel::Normal,
            'quantity' => 1,
            'total_amount' => 45,
            'payment_status' => PaymentStatus::Unpaid,
        ];
    }
}
