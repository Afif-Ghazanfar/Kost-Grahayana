<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\Tenancy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'tenancy_id' => Tenancy::factory(),
            'user_id' => fn (array $attributes) => Tenancy::find($attributes['tenancy_id'])->user_id,
            'period' => now()->format('Y-m'),
            'amount' => 750000,
            'due_date' => now()->addDays(5)->toDateString(),
            'status' => 'belum_bayar',
        ];
    }
}
