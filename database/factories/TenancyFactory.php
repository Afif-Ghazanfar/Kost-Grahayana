<?php

namespace Database\Factories;

use App\Models\Room;
use App\Models\Tenancy;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tenancy>
 */
class TenancyFactory extends Factory
{
    protected $model = Tenancy::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->penghuni(),
            'room_id' => Room::factory(),
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(3)->toDateString(),
            'monthly_price' => 750000,
            'status' => 'aktif',
        ];
    }
}
