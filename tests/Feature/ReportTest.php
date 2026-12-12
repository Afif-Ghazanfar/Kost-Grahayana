<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_and_guest_cannot_access_reports(): void
    {
        $routes = [
            route('admin.reports.index'),
            route('admin.reports.print'),
            route('admin.reports.excel'),
        ];

        foreach ($routes as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        $penghuni = User::factory()->penghuni()->create();
        $tamu = User::factory()->tamu()->create();

        foreach ($routes as $url) {
            $this->actingAs($penghuni)->get($url)->assertForbidden();
            $this->actingAs($tamu)->get($url)->assertForbidden();
        }
    }

    public function test_admin_can_filter_report_by_date_range_and_payment_status(): void
    {
        $admin = User::factory()->admin()->create();
        $roomIn = Room::factory()->create(['code' => 'A-01']);
        $roomOut = Room::factory()->create(['code' => 'A-02']);

        $tenantIn = User::factory()->penghuni()->create(['name' => 'Sari Dalam Periode']);
        $tenantPending = User::factory()->penghuni()->create(['name' => 'Dina Menunggu']);
        $tenantOut = User::factory()->penghuni()->create(['name' => 'Budi Luar Periode']);

        $tenancyIn = Tenancy::factory()->create(['user_id' => $tenantIn->id, 'room_id' => $roomIn->id]);
        $tenancyPending = Tenancy::factory()->create(['user_id' => $tenantPending->id, 'room_id' => $roomIn->id]);
        $tenancyOut = Tenancy::factory()->create(['user_id' => $tenantOut->id, 'room_id' => $roomOut->id]);

        Payment::factory()->create([
            'tenancy_id' => $tenancyIn->id,
            'user_id' => $tenantIn->id,
            'period' => '2026-11',
            'amount' => 1600000,
            'due_date' => '2026-11-10',
            'paid_at' => '2026-11-08 10:00:00',
            'status' => 'lunas',
            'verified_by' => $admin->id,
        ]);

        Payment::factory()->create([
            'tenancy_id' => $tenancyPending->id,
            'user_id' => $tenantPending->id,
            'period' => '2026-11',
            'amount' => 1600000,
            'due_date' => '2026-11-12',
            'paid_at' => '2026-11-11 09:00:00',
            'status' => 'menunggu_verifikasi',
        ]);

        Payment::factory()->create([
            'tenancy_id' => $tenancyOut->id,
            'user_id' => $tenantOut->id,
            'period' => '2026-10',
            'amount' => 1600000,
            'due_date' => '2026-10-10',
            'paid_at' => '2026-10-05 10:00:00',
            'status' => 'lunas',
        ]);

        $reservationIn = Reservation::factory()->create([
            'code' => 'RSV-NOV001',
            'name' => 'Calon November',
            'room_id' => $roomIn->id,
            'created_at' => '2026-11-15 12:00:00',
        ]);

        $reservationOut = Reservation::factory()->create([
            'code' => 'RSV-OKT001',
            'name' => 'Calon Oktober',
            'room_id' => $roomOut->id,
            'created_at' => '2026-10-15 12:00:00',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reports.index', [
                'start_date' => '2026-11-01',
                'end_date' => '2026-11-30',
            ]))
            ->assertOk()
            ->assertSee('Sari Dalam Periode')
            ->assertSee('Dina Menunggu')
            ->assertDontSee('Budi Luar Periode')
            ->assertSee($reservationIn->code)
            ->assertDontSee($reservationOut->code)
            ->assertSee('Rp 1.600.000');

        $this->actingAs($admin)
            ->get(route('admin.reports.index', [
                'start_date' => '2026-11-01',
                'end_date' => '2026-11-30',
                'payment_status' => 'lunas',
            ]))
            ->assertOk()
            ->assertSee('Sari Dalam Periode')
            ->assertDontSee('Dina Menunggu');
    }

    public function test_invalid_date_range_fails_validation(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.reports.index'))
            ->get(route('admin.reports.index', [
                'start_date' => '2026-11-20',
                'end_date' => '2026-11-05',
            ]))
            ->assertSessionHasErrors('end_date');
    }

    public function test_admin_can_view_printable_pdf_report(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Pengelola Grahayana']);
        $room = Room::factory()->create(['code' => 'B-02']);
        $tenant = User::factory()->penghuni()->create(['name' => 'Rani Cetak PDF']);
        $tenancy = Tenancy::factory()->create(['user_id' => $tenant->id, 'room_id' => $room->id]);

        Payment::factory()->create([
            'tenancy_id' => $tenancy->id,
            'user_id' => $tenant->id,
            'period' => '2026-12',
            'amount' => 1600000,
            'due_date' => '2026-12-10',
            'paid_at' => '2026-12-05 14:30:00',
            'status' => 'lunas',
            'verified_by' => $admin->id,
        ]);

        Reservation::factory()->create([
            'code' => 'RSV-PDF001',
            'name' => 'Pemesan PDF',
            'room_id' => $room->id,
            'created_at' => '2026-12-03 09:00:00',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reports.print', [
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-31',
            ]))
            ->assertOk()
            ->assertSee(config('kos.name'))
            ->assertSee('Rani Cetak PDF')
            ->assertSee('B-02')
            ->assertSee('RSV-PDF001')
            ->assertSee('Rp 1.600.000')
            ->assertSee('Pengelola Grahayana');
    }

    public function test_admin_can_export_valid_xlsx_excel_report(): void
    {
        $admin = User::factory()->admin()->create();
        $room = Room::factory()->create(['code' => 'A-09']);
        $tenant = User::factory()->penghuni()->create(['name' => 'Sinta Excel']);
        $tenancy = Tenancy::factory()->create(['user_id' => $tenant->id, 'room_id' => $room->id]);

        Payment::factory()->create([
            'tenancy_id' => $tenancy->id,
            'user_id' => $tenant->id,
            'period' => '2026-12',
            'amount' => 1600000,
            'due_date' => '2026-12-10',
            'paid_at' => '2026-12-04 11:00:00',
            'status' => 'lunas',
            'method' => 'doku_qris',
            'verified_by' => $admin->id,
        ]);

        Reservation::factory()->create([
            'code' => 'RSV-XLS001',
            'name' => 'Calon Excel',
            'room_id' => $room->id,
            'created_at' => '2026-12-02 10:00:00',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports.excel', [
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
        ]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString(
            'laporan-kos-grahayana-20261201-sd-20261231.xlsx',
            (string) $response->headers->get('Content-Disposition')
        );

        $tmpPath = tempnam(sys_get_temp_dir(), 'xlsx_test_');
        $this->assertNotFalse($tmpPath);
        file_put_contents($tmpPath, $response->getContent());

        $zip = new ZipArchive;
        $opened = $zip->open($tmpPath);
        $this->assertTrue($opened === true, 'Returned Excel payload must be a valid ZIP/XLSX archive.');

        $sheet1 = $zip->getFromName('xl/worksheets/sheet1.xml');
        $sheet2 = $zip->getFromName('xl/worksheets/sheet2.xml');
        $zip->close();
        @unlink($tmpPath);

        $this->assertIsString($sheet1);
        $this->assertIsString($sheet2);
        $this->assertStringContainsString('Sinta Excel', $sheet1);
        $this->assertStringContainsString('A-09', $sheet1);
        $this->assertStringContainsString('1600000', $sheet1);
        $this->assertStringContainsString('RSV-XLS001', $sheet2);
        $this->assertStringContainsString('Calon Excel', $sheet2);
    }
}
