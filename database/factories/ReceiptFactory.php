<?php

namespace Database\Factories;

use App\Models\Receipt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Receipt>
 */
class ReceiptFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => null,
            'number' => fake()->unique()->numerify('REC-####'),
            'issuer_name' => fake()->name(),
            'issuer_tax_id' => fake()->optional()->numerify('########-#'),
            'recipient_name' => fake()->name(),
            'recipient_tax_id' => fake()->optional()->numerify('########-#'),
            'amount' => fake()->randomFloat(2, 1, 10000),
            'currency' => fake()->randomElement(['USD', 'EUR', 'ARS', 'BOB', 'BRL', 'CLP', 'COP', 'MXN', 'PEN', 'UYU']),
            'issue_date' => fake()->date(),
            'notes' => fake()->optional()->sentence(),
            'status' => 'issued',
        ];
    }
}
