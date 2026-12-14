<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(['lost', 'found']);

        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'location_id' => Location::factory(),
            'type' => $type,
            'title' => fake()->sentence(4),
            'specific_location' => fake()->sentence(5),
            'incident_date' => fake()->dateTimeBetween('-10 days', 'now')->format('Y-m-d'),
            'description' => fake()->paragraph(),
            'photo_path' => null,
            'verification_question' => fake()->sentence(6),
            'status' => 'open',
            'is_taken_down' => false,
            'takedown_reason' => null,
            'resolved_at' => null,
        ];
    }

    public function lost(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => 'lost',
        ]);
    }

    public function found(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => 'found',
        ]);
    }

    public function resolved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'resolved',
            'resolved_at' => now(),
        ]);
    }
}
