<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\ItemReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemReport>
 */
class ItemReportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'item_id' => Item::factory(),
            'reporter_id' => User::factory(),
            'reason' => fake()->randomElement(['spam', 'fraud', 'inappropriate', 'other']),
            'details' => fake()->sentence(12),
            'status' => 'pending',
            'reviewed_by' => null,
            'reviewed_at' => null,
        ];
    }
}
