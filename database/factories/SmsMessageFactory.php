<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\SmsMessage>
 */
class SmsMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'recipient' => $this->faker->phoneNumber,
            'message_content' => $this->faker->sentence,
            'status' => $this->faker->randomElement(['pending', 'scheduled', 'sent', 'failed']),
            'scheduled_at' => $this->faker->optional()->dateTimeBetween('now', '+1 week'),
            'sent_at' => $this->faker->optional()->dateTimeBetween('-1 week', 'now'),
            'error_message' => $this->faker->optional()->sentence,
            'external_message_id' => $this->faker->optional()->uuid,
        ];
    }
}
