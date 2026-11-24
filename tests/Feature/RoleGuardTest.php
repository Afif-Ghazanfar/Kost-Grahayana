<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_penghuni_cannot_access_admin_area(): void
    {
        $this->actingAs(User::factory()->penghuni()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_tamu_cannot_access_tenant_area(): void
    {
        $this->actingAs(User::factory()->tamu()->create())
            ->get(route('tenant.dashboard'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('tenant.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_admin_can_access_admin_area(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.dashboard'))
            ->assertOk();
    }
}
