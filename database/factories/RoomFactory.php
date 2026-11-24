<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    protected $model = Room::class;

    public function definition(): array
    {
        return [
            'code' => 'K'.fake()->unique()->numberBetween(101, 999),
            'name' => 'Kamar '.fake()->numberBetween(1, 50),
            'type' => 'Standar',
            'price' => 750000,
            'size_m2' => 12,
            'facilities' => 'AC, WiFi',
            'description' => 'Kamar uji',
            'status' => 'tersedia',
        ];
    }

    public function terisi(): static
    {
        return $this->state(fn () => ['status' => 'terisi']);
    }
}
