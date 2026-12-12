<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_search_and_filter_users_list(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Utama']);
        $penghuni = User::factory()->penghuni()->create(['name' => 'Rani Puspita']);
        $inactive = User::factory()->tamu()->inactive()->create(['name' => 'Akun Nonaktif']);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Admin Utama')
            ->assertSee('Rani Puspita')
            ->assertSee('Akun Nonaktif');

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['q' => 'Rani']))
            ->assertOk()
            ->assertSee('Rani Puspita')
            ->assertDontSee('Akun Nonaktif');

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['status' => 'nonaktif']))
            ->assertOk()
            ->assertSee('Akun Nonaktif')
            ->assertDontSee($penghuni->name);
    }

    public function test_admin_can_create_user_with_chosen_role(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Pengelola Baru',
                'email' => 'pengelola.baru@grahayana.test',
                'phone' => '081234560001',
                'role' => User::ROLE_ADMIN,
                'password' => 'rahasia123',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $created = User::where('email', 'pengelola.baru@grahayana.test')->firstOrFail();
        $this->assertSame(User::ROLE_ADMIN, $created->role);
        $this->assertTrue($created->isActive());
        $this->assertNotNull($created->email_verified_at);
        $this->assertTrue(Hash::check('rahasia123', $created->password));
    }

    public function test_admin_can_update_user_details_and_optional_password(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->tamu()->create([
            'name' => 'Dewi Lama',
            'email' => 'dewi.lama@example.test',
            'phone' => '081111111111',
        ]);
        $originalHash = $target->password;

        $this->actingAs($admin)
            ->put(route('admin.users.update', $target), [
                'name' => 'Dewi Baru',
                'email' => 'dewi.baru@example.test',
                'phone' => '082222222222',
                'role' => User::ROLE_PENGHUNI,
                'password' => '',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $target->refresh();
        $this->assertSame('Dewi Baru', $target->name);
        $this->assertSame('dewi.baru@example.test', $target->email);
        $this->assertSame('082222222222', $target->phone);
        $this->assertSame(User::ROLE_PENGHUNI, $target->role);
        $this->assertSame($originalHash, $target->password);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $target), [
                'name' => 'Dewi Baru',
                'email' => 'dewi.baru@example.test',
                'phone' => '082222222222',
                'role' => User::ROLE_PENGHUNI,
                'password' => 'sandibaru123',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertTrue(Hash::check('sandibaru123', $target->fresh()->password));
    }

    public function test_admin_can_change_user_role_inline(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->tamu()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.role', $user), ['role' => User::ROLE_PENGHUNI])
            ->assertSessionHas('success');

        $this->assertSame(User::ROLE_PENGHUNI, $user->fresh()->role);
    }

    public function test_admin_can_deactivate_and_reactivate_user(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->penghuni()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $user))
            ->assertSessionHas('success');

        $this->assertFalse($user->fresh()->isActive());

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $user))
            ->assertSessionHas('success');

        $this->assertTrue($user->fresh()->isActive());
    }

    public function test_deactivated_user_cannot_login_and_active_session_is_logged_out(): void
    {
        $user = User::factory()->penghuni()->inactive()->create([
            'email' => 'nonaktif@example.test',
        ]);

        $this->post(route('login.attempt'), [
            'email' => 'nonaktif@example.test',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        // Jika sudah login lalu dinonaktifkan, request berikutnya langsung dikeluarkan.
        $activeUser = User::factory()->penghuni()->create();
        $this->actingAs($activeUser)
            ->get(route('tenant.dashboard'))
            ->assertOk();

        $activeUser->update(['is_active' => false]);

        $this->actingAs($activeUser->fresh())
            ->get(route('tenant.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_admin_cannot_demote_or_deactivate_self_or_last_active_admin(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.role', $admin), ['role' => User::ROLE_PENGHUNI])
            ->assertSessionHas('error');
        $this->assertSame(User::ROLE_ADMIN, $admin->fresh()->role);

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $admin))
            ->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->isActive());

        $otherAdmin = User::factory()->admin()->create();
        $admin->update(['is_active' => false]);

        $this->actingAs($otherAdmin)
            ->patch(route('admin.users.status', $otherAdmin))
            ->assertSessionHas('error');
        $this->assertTrue($otherAdmin->fresh()->isActive());
    }

    public function test_non_admin_cannot_access_user_management_routes(): void
    {
        $penghuni = User::factory()->penghuni()->create();
        $tamu = User::factory()->tamu()->create();
        $target = User::factory()->tamu()->create();

        foreach ([$penghuni, $tamu] as $actor) {
            $this->actingAs($actor)->get(route('admin.users.index'))->assertForbidden();
            $this->actingAs($actor)->post(route('admin.users.store'), [])->assertForbidden();
            $this->actingAs($actor)->patch(route('admin.users.role', $target), ['role' => User::ROLE_ADMIN])->assertForbidden();
            $this->actingAs($actor)->patch(route('admin.users.status', $target))->assertForbidden();
        }
    }

    public function test_halaman_kelola_pengguna_tetap_aman_tanpa_kolom_is_active(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Utama']);
        $target = User::factory()->tamu()->create(['name' => 'Calon Penyewa']);

        Schema::table('users', function (Blueprint $table): void {
            try {
                $table->dropIndex(['is_active']);
            } catch (\Throwable) {
            }
            $table->dropColumn('is_active');
        });

        try {
            $this->actingAs($admin)
                ->get(route('admin.users.index'))
                ->assertOk()
                ->assertSee('Admin Utama')
                ->assertSee('Calon Penyewa')
                ->assertSee('php artisan migrate');

            $this->actingAs($admin)
                ->get(route('admin.users.create'))
                ->assertOk();

            $this->actingAs($admin)
                ->post(route('admin.users.store'), [
                    'name' => 'Akun Tanpa Kolom',
                    'email' => 'tanpa.kolom@example.test',
                    'phone' => '081234567890',
                    'role' => User::ROLE_PENGHUNI,
                    'password' => 'rahasia123',
                ])
                ->assertRedirect(route('admin.users.index'))
                ->assertSessionHas('success');

            $this->actingAs($admin)
                ->patch(route('admin.users.role', $target), ['role' => User::ROLE_PENGHUNI])
                ->assertSessionHas('success');

            $this->assertSame(User::ROLE_PENGHUNI, $target->fresh()->role);

            $this->actingAs($admin)
                ->patch(route('admin.users.status', $target))
                ->assertSessionHas('error');
        } finally {
            if (! Schema::hasColumn('users', 'is_active')) {
                Schema::table('users', function (Blueprint $table): void {
                    $table->boolean('is_active')->default(true)->index()->after('role');
                });
            }
        }
    }
}
