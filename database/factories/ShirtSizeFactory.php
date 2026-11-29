<?php

namespace Database\Factories;

use App\Models\ShirtSize;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ShirtSize> */
class ShirtSizeFactory extends Factory
{
    protected $model = ShirtSize::class;

    public function definition(): array
    {
        return [
            'organization_id' => app(TenantContext::class)->id(),
            'label' => strtoupper(fake()->unique()->lexify('T???')),
            'sort_order' => fake()->numberBetween(1, 6),
        ];
    }
}
