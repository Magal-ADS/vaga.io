<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Registration;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'organization_id' => app(TenantContext::class)->id(),
            'payable_type' => Registration::class,
            'payable_id' => Registration::factory(),
            'type' => 'registration',
            'amount' => 110,
            'method' => null,
            'paid_at' => null,
            'status' => PaymentStatus::Unpaid,
            'recorded_by' => null,
        ];
    }
}
