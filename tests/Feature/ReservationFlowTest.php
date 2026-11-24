<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationFlowTest extends TestCase
{
    use RefreshDatabase;

    private function payload(Room $room): array
    {
        return [
            'room_id' => $room->id,
            'name' => 'Calon Penyewa',
            'phone' => '081808055521',
            'start_date' => now()->addDays(2)->toDateString(),
            'duration_months' => 3,
        ];
    }

    public function test_approval_creates_tenancy_invoice_and_occupies_room(): void
    {
        $room = Room::factory()->create();
        $calon = User::factory()->tamu()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($calon)->post(route('reservations.store'), $this->payload($room))
            ->assertSessionHas('success');

        $reservation = Reservation::firstOrFail();
        $this->assertSame('menunggu', $reservation->status);
        $this->assertSame('booking', $room->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.reservations.decide', $reservation), ['decision' => 'disetujui'])
            ->assertSessionHas('success');

        $this->assertSame('disetujui', $reservation->fresh()->status);
        $this->assertSame('terisi', $room->fresh()->status);
        $this->assertSame(User::ROLE_PENGHUNI, $calon->fresh()->role);

        $tenancy = Tenancy::where('reservation_id', $reservation->id)->firstOrFail();
        $this->assertSame('aktif', $tenancy->status);
        $this->assertDatabaseHas('payments', [
            'tenancy_id' => $tenancy->id,
            'user_id' => $calon->id,
            'status' => 'belum_bayar',
        ]);
    }

    public function test_rejection_returns_room_to_available(): void
    {
        $room = Room::factory()->create();
        $calon = User::factory()->tamu()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($calon)->post(route('reservations.store'), $this->payload($room));
        $reservation = Reservation::firstOrFail();

        $this->actingAs($admin)
            ->patch(route('admin.reservations.decide', $reservation), ['decision' => 'ditolak'])
            ->assertSessionHas('success');

        $this->assertSame('ditolak', $reservation->fresh()->status);
        $this->assertSame('tersedia', $room->fresh()->status);
        $this->assertDatabaseCount('tenancies', 0);
    }

    public function test_second_pending_reservation_for_same_room_is_rejected(): void
    {
        $room = Room::factory()->create();
        $first = User::factory()->tamu()->create();
        $second = User::factory()->tamu()->create();

        $this->actingAs($first)->post(route('reservations.store'), $this->payload($room))
            ->assertSessionHas('success');

        $this->actingAs($second)->post(route('reservations.store'), $this->payload($room))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('reservations', 1);
        $this->assertSame($first->id, Reservation::firstOrFail()->user_id);
    }

    public function test_double_approval_is_rejected(): void
    {
        $room = Room::factory()->create();
        $calon = User::factory()->tamu()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($calon)->post(route('reservations.store'), $this->payload($room));
        $reservation = Reservation::firstOrFail();

        $this->actingAs($admin)
            ->patch(route('admin.reservations.decide', $reservation), ['decision' => 'disetujui'])
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->patch(route('admin.reservations.decide', $reservation), ['decision' => 'disetujui'])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('tenancies', 1);
        $this->assertSame(1, Payment::count());
    }

    public function test_approval_rejected_when_room_already_has_active_contract(): void
    {
        $room = Room::factory()->create();
        $calon = User::factory()->tamu()->create();
        $admin = User::factory()->admin()->create();
        $reservation = Reservation::factory()->create([
            'user_id' => $calon->id,
            'room_id' => $room->id,
        ]);

        Tenancy::factory()->create(['room_id' => $room->id, 'status' => 'aktif']);
        $room->update(['status' => 'terisi']);

        $this->actingAs($admin)
            ->patch(route('admin.reservations.decide', $reservation), ['decision' => 'disetujui'])
            ->assertSessionHas('error');

        $this->assertSame('menunggu', $reservation->fresh()->status);
        $this->assertDatabaseCount('tenancies', 1);
    }

    public function test_track_is_case_insensitive_and_safe_without_code(): void
    {
        $reservation = Reservation::factory()->create(['code' => 'RSV-ABC123']);

        $this->get(route('reservations.track', strtolower($reservation->code)))
            ->assertOk()
            ->assertSee('RSV-ABC123');

        $this->get(route('reservations.track'))->assertOk();
        $this->get(route('reservations.track', 'RSV-TIDAKADA'))->assertSessionHas('error');
    }
}
