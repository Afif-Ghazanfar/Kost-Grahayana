<?php

namespace Tests\Feature;

use App\Models\MaintenanceTicket;
use App\Models\Tenancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketFlowTest extends TestCase
{
    use RefreshDatabase;

    private function payload(): array
    {
        return [
            'title' => 'Air kran bocor',
            'category' => 'Air',
            'description' => 'Kran kamar mandi menetes terus.',
        ];
    }

    public function test_tenant_without_active_contract_cannot_create_ticket(): void
    {
        $tenant = User::factory()->penghuni()->create();

        $this->actingAs($tenant)
            ->post(route('tenant.tickets.store'), $this->payload())
            ->assertSessionHas('error');

        $this->assertDatabaseCount('maintenance_tickets', 0);
    }

    public function test_tenant_with_active_contract_can_create_ticket(): void
    {
        $tenancy = Tenancy::factory()->create();

        $this->actingAs($tenancy->user)
            ->post(route('tenant.tickets.store'), $this->payload())
            ->assertSessionHas('success');

        $ticket = MaintenanceTicket::firstOrFail();
        $this->assertSame($tenancy->room_id, $ticket->room_id);
        $this->assertSame($tenancy->user_id, $ticket->user_id);
        $this->assertSame('pending', $ticket->status);
    }

    public function test_ticket_update_sets_and_clears_resolved_at(): void
    {
        $ticket = MaintenanceTicket::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.tickets.update', $ticket), ['status' => 'selesai'])
            ->assertSessionHas('success');

        $this->assertNotNull($ticket->fresh()->resolved_at);

        $this->actingAs($admin)
            ->patch(route('admin.tickets.update', $ticket), ['status' => 'diproses'])
            ->assertSessionHas('success');

        $this->assertNull($ticket->fresh()->resolved_at);
    }
}
