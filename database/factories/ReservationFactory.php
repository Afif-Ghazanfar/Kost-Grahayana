<?php

namespace Database\Factories;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reservation>
 */
class ReservationFactory extends Factory
{
    protected $model = Reservation::class;

    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('RSV-######'),
            'user_id' => User::factory(),
            'room_id' => Room::factory(),
            'name' => fake()->name(),
            'phone' => '0812'.fake()->numerify('######'),
            'start_date' => now()->addDays(3)->toDateString(),
            'duration_months' => 3,
            'status' => 'menunggu',
        ];
    }
}
