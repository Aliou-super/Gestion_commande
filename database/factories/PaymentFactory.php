<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentType;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reference' => 'PAY-'.fake()->unique()->numerify('#########'),
            'order_id' => Order::factory(),
            'user_id' => User::factory()->admin(),
            'type' => PaymentType::Payment,
            'method' => fake()->randomElement(PaymentMethod::cases()),
            'amount' => fake()->randomFloat(2, 5, 500),
            'status' => PaymentRecordStatus::Completed,
            'paid_at' => now(),
            'notes' => fake()->optional(0.25)->sentence(),
        ];
    }

    public function refund(): static
    {
        return $this->state(fn (array $attributes) => [
            'reference' => 'REF-'.fake()->unique()->numerify('#########'),
            'type' => PaymentType::Refund,
        ]);
    }
}
