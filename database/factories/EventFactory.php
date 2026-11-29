<?php

namespace Database\Factories;

use App\Enums\EventStatus;
use App\Enums\PaymentMethod;
use App\Models\Event;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Event> */
class EventFactory extends Factory
{
    protected $model = Event::class;

    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);

        return [
            'organization_id' => app(TenantContext::class)->id(),
            'title' => $title,
            'slug' => Str::slug($title),
            'category' => fake()->randomElement(['Retiro', 'Peregrinação', 'Passeio', 'Encontro']),
            'description' => fake()->paragraph(),
            'starts_on' => now()->addMonth()->toDateString(),
            'ends_on' => now()->addMonth()->addDays(3)->toDateString(),
            'location' => fake()->city(),
            'minimum_age' => 12,
            'registration_price' => 110,
            'shirt_price' => 45,
            'shirt_enabled' => true,
            'schedule' => [],
            'payment_methods' => [PaymentMethod::Pix->value],
            'status' => EventStatus::Draft,
            'registrations_open' => false,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'status' => EventStatus::Published,
            'registrations_open' => true,
        ]);
    }
}
