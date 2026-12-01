<?php

namespace Database\Factories;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Registration;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Registration> */
class RegistrationFactory extends Factory
{
    protected $model = Registration::class;

    public function definition(): array
    {
        return [
            'organization_id' => app(TenantContext::class)->id(),
            'event_id' => Event::factory(),
            'tracking_code' => strtoupper(Str::random(12)),
            'full_name' => fake()->name(),
            'birth_date' => fake()->dateTimeBetween('-45 years', '-12 years')->format('Y-m-d'),
            'phone' => fake()->numerify('119########'),
            'address' => fake()->address(),
            'guardian_one_name' => null,
            'guardian_one_phone' => null,
            'guardian_two_name' => null,
            'guardian_two_phone' => null,
            'allergy' => null,
            'dietary_restriction' => null,
            'uses_continuous_medication' => null,
            'continuous_medication_details' => null,
            'sport' => fake()->randomElement(['Futebol', 'Vôlei', 'Nenhum']),
            'likes_dancing' => fake()->boolean(),
            'likes_games' => fake()->boolean(),
            'instrument' => null,
            'sings' => fake()->boolean(),
            'dances' => fake()->boolean(),
            'talent' => null,
            'previous_retreat' => fake()->boolean(),
            'ministry' => null,
            'authorizes_image' => fake()->boolean(),
            'guardians_consent' => false,
            'privacy_accepted_at' => now(),
            'privacy_acceptance_ip' => '127.0.0.1',
            'joined_group' => fake()->boolean(),
            'status' => RegistrationStatus::Pending,
        ];
    }

    public function minor(): static
    {
        return $this->state(fn (): array => [
            'birth_date' => fake()->dateTimeBetween('-17 years', '-12 years')->format('Y-m-d'),
            'guardian_one_name' => fake()->name(),
            'guardian_one_phone' => fake()->numerify('119########'),
            'guardian_two_name' => fake()->name(),
            'guardian_two_phone' => fake()->numerify('119########'),
            'guardians_consent' => true,
        ]);
    }
}
