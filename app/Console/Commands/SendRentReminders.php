<?php

namespace App\Console\Commands;

use App\Models\Tenancy;
use Illuminate\Console\Command;

/**
 * UC-24 Mengirim Pengingat Masa Sewa (H-7).
 * Dijalankan penjadwal harian; hasilnya tampil pada dashboard admin.
 */
class SendRentReminders extends Command
{
    protected $signature = 'kos:ingatkan-sewa {--hari=7}';

    protected $description = 'Menandai kontrak sewa yang berakhir dalam N hari (default H-7)';

    public function handle(): int
    {
        $days = (int) $this->option('hari');
        $tenancies = Tenancy::with(['user', 'room'])->endingSoon($days)->orderBy('end_date')->get();

        if ($tenancies->isEmpty()) {
            $this->info('Tidak ada kontrak yang berakhir dalam '.$days.' hari.');

            return self::SUCCESS;
        }

        foreach ($tenancies as $tenancy) {
            $this->warn(sprintf(
                'PENGINGAT H-%d: %s (%s) berakhir %s — kamar %s',
                $tenancy->daysLeft(),
                $tenancy->user->name,
                $tenancy->user->email,
                $tenancy->end_date->toDateString(),
                $tenancy->room->code,
            ));
        }

        $this->info($tenancies->count().' kontrak ditandai untuk pengingat masa sewa.');

        return self::SUCCESS;
    }
}
