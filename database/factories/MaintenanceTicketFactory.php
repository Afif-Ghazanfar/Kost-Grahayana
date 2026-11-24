<?php

namespace Database\Factories;

use App\Models\MaintenanceTicket;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceTicket>
 */
class MaintenanceTicketFactory extends Factory
{
    protected $model = MaintenanceTicket::class;

    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('TKT-######'),
            'user_id' => User::factory()->penghuni(),
            'room_id' => Room::factory(),
            'category' => 'Listrik',
            'title' => 'Lampu kamar mati',
            'description' => 'Lampu utama tidak menyala sejak pagi.',
            'status' => 'pending',
        ];
    }
}
