<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\Tenancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenancyGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_ending_tenancy_frees_room_and_second_attempt_is_rejected(): void
    {
        $tenancy = Tenancy::factory()->create();
        $tenancy->room->update(['status' => 'terisi']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.tenants.tenancy.end', $tenancy))
            ->assertSessionHas('success');

        $this->assertSame('selesai', $tenancy->fresh()->status);
        $this->assertSame('tersedia', $tenancy->room->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.tenants.tenancy.end', $tenancy))
            ->assertSessionHas('error');

        $this->assertSame('selesai', $tenancy->fresh()->status);
    }

    public function test_ending_one_contract_keeps_room_occupied_by_another_active_contract(): void
    {
        $room = Room::factory()->terisi()->create();
        $first = Tenancy::factory()->create(['room_id' => $room->id]);
        Tenancy::factory()->create(['room_id' => $room->id]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.tenants.tenancy.end', $first))
            ->assertSessionHas('success');

        $this->assertSame('terisi', $room->fresh()->status);
    }

    public function test_room_cannot_be_marked_available_while_contract_is_active(): void
    {
        $tenancy = Tenancy::factory()->create();
        $room = $tenancy->room;
        $room->update(['status' => 'terisi']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.rooms.status', $room), ['status' => 'tersedia'])
            ->assertSessionHas('error');

        $this->assertSame('terisi', $room->fresh()->status);
    }

    public function test_new_contract_is_rejected_for_occupied_room(): void
    {
        $room = Room::factory()->terisi()->create();
        Tenancy::factory()->create(['room_id' => $room->id]);
        $calon = User::factory()->penghuni()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.tenants.tenancy.store'), [
                'user_id' => $calon->id,
                'room_id' => $room->id,
                'start_date' => now()->toDateString(),
                'duration_months' => 3,
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('tenancies', 1);
        $this->assertDatabaseCount('payments', 0);
    }
}
