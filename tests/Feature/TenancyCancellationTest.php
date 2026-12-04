<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\Tenancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenancyCancellationTest extends TestCase
{
    use RefreshDatabase;

    public function test_penghuni_dapat_mengajukan_pembatalan_beserta_alasan(): void
    {
        $tenancy = Tenancy::factory()->create();
        $tenancy->room->update(['status' => 'terisi']);

        $this->actingAs($tenancy->user)
            ->post(route('tenant.tenancy.cancel'), [
                'cancel_reason' => 'Pindah tugas ke luar kota mulai bulan depan.',
            ])
            ->assertSessionHas('success');

        $tenancy->refresh();
        $this->assertNotNull($tenancy->cancel_requested_at);
        $this->assertSame('Pindah tugas ke luar kota mulai bulan depan.', $tenancy->cancel_reason);
        $this->assertSame('aktif', $tenancy->status, 'Kontrak belum berakhir sebelum pengelola memutuskan.');
        $this->assertSame('terisi', $tenancy->room->fresh()->status);
    }

    public function test_alasan_pembatalan_terlalu_pendek_ditolak(): void
    {
        $tenancy = Tenancy::factory()->create();

        $this->actingAs($tenancy->user)
            ->from(route('tenant.dashboard'))
            ->post(route('tenant.tenancy.cancel'), ['cancel_reason' => 'bosan'])
            ->assertSessionHasErrors('cancel_reason');

        $this->assertNull($tenancy->fresh()->cancel_requested_at);
    }

    public function test_pengajuan_kedua_ditolak_selama_masih_menunggu(): void
    {
        $tenancy = Tenancy::factory()->create(['cancel_requested_at' => now(), 'cancel_reason' => 'Alasan pertama yang cukup panjang.']);

        $this->actingAs($tenancy->user)
            ->post(route('tenant.tenancy.cancel'), ['cancel_reason' => 'Alasan kedua yang juga cukup panjang.'])
            ->assertSessionHas('error');

        $this->assertSame('Alasan pertama yang cukup panjang.', $tenancy->fresh()->cancel_reason);
    }

    public function test_pengelola_menyetujui_ajuan_menutup_kontrak_dan_mengosongkan_kamar(): void
    {
        $tenancy = Tenancy::factory()->create([
            'cancel_requested_at' => now(),
            'cancel_reason' => 'Kontrak kerja berakhir lebih cepat.',
        ]);
        $tenancy->room->update(['status' => 'terisi']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.tenants.tenancy.cancel.decide', $tenancy), [
                'decision' => 'setujui',
                'cancel_note' => 'Disetujui; kamar dapat dipasarkan kembali.',
            ])
            ->assertSessionHas('success');

        $tenancy->refresh();
        $this->assertSame('dibatalkan', $tenancy->status);
        $this->assertSame('penghuni', $tenancy->cancelled_by);
        $this->assertNotNull($tenancy->cancelled_at);
        $this->assertSame('tersedia', $tenancy->room->fresh()->status);
    }

    public function test_pengelola_menolak_ajuan_sehingga_kontrak_tetap_berjalan(): void
    {
        $tenancy = Tenancy::factory()->create([
            'cancel_requested_at' => now(),
            'cancel_reason' => 'Ingin pindah lebih dekat kantor.',
        ]);
        $tenancy->room->update(['status' => 'terisi']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.tenants.tenancy.cancel.decide', $tenancy), [
                'decision' => 'tolak',
                'cancel_note' => 'Kontrak minimum enam bulan belum terpenuhi.',
            ])
            ->assertSessionHas('success');

        $tenancy->refresh();
        $this->assertSame('aktif', $tenancy->status);
        $this->assertNull($tenancy->cancel_requested_at);
        $this->assertStringContainsString('Ditolak pengelola', (string) $tenancy->cancel_note);
        $this->assertSame('terisi', $tenancy->room->fresh()->status);
    }

    public function test_pengelola_dapat_membatalkan_sewa_dengan_alasan(): void
    {
        $tenancy = Tenancy::factory()->create();
        $tenancy->room->update(['status' => 'terisi']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.tenants.tenancy.cancel', $tenancy), [
                'cancel_note' => 'Kamar dipakai untuk perbaikan menyeluruh.',
            ])
            ->assertSessionHas('success');

        $tenancy->refresh();
        $this->assertSame('dibatalkan', $tenancy->status);
        $this->assertSame('pengelola', $tenancy->cancelled_by);
        $this->assertSame('Kamar dipakai untuk perbaikan menyeluruh.', $tenancy->cancel_note);
        $this->assertSame('tersedia', $tenancy->room->fresh()->status);
    }

    public function test_pembatalan_pengelola_wajib_menyertakan_alasan(): void
    {
        $tenancy = Tenancy::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.tenants.index'))
            ->post(route('admin.tenants.tenancy.cancel', $tenancy), ['cancel_note' => 'x'])
            ->assertSessionHasErrors('cancel_note');

        $this->assertSame('aktif', $tenancy->fresh()->status);
    }

    public function test_kontrak_yang_sudah_dibatalkan_tidak_dapat_diakhiri_lagi(): void
    {
        $tenancy = Tenancy::factory()->create([
            'status' => 'dibatalkan',
            'cancelled_at' => now(),
            'cancelled_by' => 'pengelola',
            'cancel_note' => 'Sudah dibatalkan sebelumnya.',
        ]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.tenants.tenancy.end', $tenancy))
            ->assertSessionHas('error');

        $this->assertSame('dibatalkan', $tenancy->fresh()->status);
    }

    public function test_pembatalan_hanya_berlaku_untuk_kontrak_milik_penghuni_yang_masuk(): void
    {
        $lain = Tenancy::factory()->create(['cancel_requested_at' => now(), 'cancel_reason' => 'Alasan milik orang lain.']);
        $penghuniLain = User::factory()->penghuni()->create();

        $this->actingAs($penghuniLain)
            ->post(route('tenant.tenancy.cancel'), ['cancel_reason' => 'Saya ingin membatalkan kontrak orang lain.'])
            ->assertSessionHas('error');

        $this->assertSame('Alasan milik orang lain.', $lain->fresh()->cancel_reason);
    }

    public function test_bukan_pengelola_tidak_dapat_membatalkan_sewa(): void
    {
        $tenancy = Tenancy::factory()->create();

        $this->actingAs($tenancy->user)
            ->post(route('admin.tenants.tenancy.cancel', $tenancy), ['cancel_note' => 'Mencoba membatalkan lewat jalur pengelola.'])
            ->assertForbidden();

        $this->assertSame('aktif', $tenancy->fresh()->status);
    }
}