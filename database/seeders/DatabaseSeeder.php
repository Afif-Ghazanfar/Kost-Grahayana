<?php

namespace Database\Seeders;

use App\Models\MaintenanceTicket;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Pengelola Kos Grahayana',
            'email' => 'admin@grahayana.test',
            'phone' => '081234567890',
            'password' => 'password',
            'role' => User::ROLE_ADMIN,
            'email_verified_at' => now(),
        ]);

        $types = [
            'A' => ['name' => 'Kamar Mandi Luar', 'price' => 1600000,
                'facilities' => 'Kasur 120x200, Lemari, Meja, Jendela, Kamar Mandi Luar (bersama)'],
            'B' => ['name' => 'Kamar Mandi Dalam', 'price' => 1600000,
                'facilities' => 'Kasur 100x200, Lemari, Meja, Jendela, Kamar Mandi Dalam'],
        ];

        $rooms = collect();
        foreach ($types as $blok => $type) {
            for ($i = 1; $i <= 8; $i++) {
                $code = sprintf('%s-%02d', $blok, $i);
                $rooms->push(Room::create([
                    'code' => $code,
                    'name' => 'Kamar '.$code,
                    'type' => $type['name'],
                    'price' => $type['price'],
                    'size_m2' => null,
                    'facilities' => $type['facilities'],
                    'description' => $type['name'].' di Kos Grahayana, Cluster Grahayana. Blok '.$blok.', '
                        .'bangunan dua lantai dengan balkon lantai 2 dan rooftop lantai 3. '
                        .'Air minum, gas masak, dapur, kulkas, dan WiFi tersedia gratis untuk penghuni.',
                    'photo' => 'grahayana-card.jpg',
                    'status' => 'tersedia',
                ]));
            }
        }

        // tiga penghuni aktif sebagai contoh data
        $tenants = [
            ['Rani Puspita', 'rani@example.test', '081377700011', 1, -5, 6],   // A-02
            ['Budi Santoso', 'budi@example.test', '081377700022', 5, -9, 12], // A-06
            ['Sinta Marlina', 'sinta@example.test', '081377700033', 10, -2, 3], // B-03
        ];

        foreach ($tenants as $i => [$name, $email, $phone, $roomIdx, $startOffset, $months]) {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'password' => 'password',
                'role' => User::ROLE_PENGHUNI,
                'email_verified_at' => now(),
            ]);

            $room = $rooms[$roomIdx];
            $start = now()->addMonths($startOffset)->startOfMonth();

            $tenancy = Tenancy::create([
                'user_id' => $user->id,
                'room_id' => $room->id,
                'start_date' => $start,
                'end_date' => $start->copy()->addMonths($months),
                'monthly_price' => $room->price,
                'status' => 'aktif',
            ]);
            $room->update(['status' => 'terisi']);

            foreach (range(0, 2) as $m) {
                $period = $start->copy()->addMonths($m);
                if ($period->greaterThan(now())) {
                    break;
                }
                $status = $m === 0 ? 'lunas' : ($m === 1 ? 'lunas' : 'belum_bayar');

                Payment::create([
                    'tenancy_id' => $tenancy->id,
                    'user_id' => $user->id,
                    'period' => $period->format('Y-m'),
                    'amount' => $tenancy->monthly_price,
                    'due_date' => $period->copy()->day(10),
                    'status' => $status,
                    'verified_at' => $status === 'lunas' ? $period->copy()->day(8) : null,
                    'verified_by' => $status === 'lunas' ? $admin->id : null,
                    'paid_at' => $status === 'lunas' ? $period->copy()->day(7) : null,
                ]);
            }
        }

        // satu kontrak menjelang berakhir (< 7 hari) supaya pengingat H-7 ikut tampil
        \App\Models\Tenancy::where('user_id', User::where('email', 'sinta@example.test')->value('id'))
            ->update(['end_date' => now()->addDays(5)->toDateString()]);

        // satu kamar berstatus booking dari pengajuan yang belum divalidasi
        $rooms[12]->update(['status' => 'booking']);   // B-05
        $candidate = User::create([
            'name' => 'Dewi Anggraini',
            'email' => 'dewi@example.test',
            'phone' => '081377700044',
            'password' => 'password',
            'role' => User::ROLE_TAMU,
            'email_verified_at' => now(),
        ]);

        \App\Models\Reservation::create([
            'code' => 'RSV-DEMO01',
            'user_id' => $candidate->id,
            'room_id' => $rooms[12]->id,
            'name' => $candidate->name,
            'phone' => $candidate->phone,
            'start_date' => now()->addDays(10),
            'duration_months' => 6,
            'note' => 'Mohon kamar yang tidak menghadap jalan utama.',
            'status' => 'menunggu',
        ]);

        // contoh tiket keluhan
        MaintenanceTicket::create([
            'code' => 'TKT-DEMO01',
            'user_id' => User::where('email', 'rani@example.test')->first()->id,
            'room_id' => $rooms[1]->id,
            'category' => 'Air',
            'title' => 'Keran kamar mandi menetes',
            'description' => 'Keran air di kamar mandi menetes sejak dua hari lalu dan cukup berisik saat malam.',
            'status' => 'diproses',
            'admin_note' => 'Teknisi dijadwalkan datang besok pagi.',
        ]);

        MaintenanceTicket::create([
            'code' => 'TKT-DEMO02',
            'user_id' => User::where('email', 'budi@example.test')->first()->id,
            'room_id' => $rooms[5]->id,
            'category' => 'Listrik',
            'title' => 'Lampu koridor blok A mati',
            'description' => 'Lampu koridor depan kamar A-02 mati sejak semalam.',
            'status' => 'pending',
        ]);
    }
}
