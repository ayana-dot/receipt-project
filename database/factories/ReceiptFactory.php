<?php

namespace Database\Factories;

use App\Models\Receipt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Receipt>
 */
class ReceiptFactory extends Factory
{
    public function definition(): array
    {
        return [
            'number' => 'REC-' . str_pad((string) fake()->unique()->numberBetween(1, 99999), 4, '0', STR_PAD_LEFT),
            'customer_name' => fake()->name(),
            'customer_email' => fake()->optional()->safeEmail(),
            'amount' => fake()->randomFloat(2, 1, 10000),
            'currency' => fake()->randomElement(['USD', 'EUR', 'COP', 'MXN']),
            'status' => fake()->randomElement([Receipt::STATUS_PENDING, Receipt::STATUS_PAID, Receipt::STATUS_CANCELLED]),
            'issued_at' => fake()->dateTime()->format('Y-m-d H:i:s'),
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => Receipt::STATUS_PENDING]);
    }

    public function paid(): static
    {
        return $this->state(fn () => ['status' => Receipt::STATUS_PAID]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => Receipt::STATUS_CANCELLED]);
    }
}
