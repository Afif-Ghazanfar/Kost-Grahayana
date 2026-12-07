<?php

namespace App\Console\Commands;

use App\Mail\RentExpiryReminderMail;
use App\Models\Tenancy;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * UC-24 Mengirim Pengingat Masa Sewa ke Gmail Penghuni (H-7, H-3, H-1).
 */
class SendRentReminders extends Command
{
    protected $signature = 'kos:ingatkan-sewa
        {--hari= : Kirim untuk sisa hari tertentu saja}
        {--milestone=7,3,1 : Daftar H-n dipisah koma}
        {--force : Kirim ulang walau milestone yang sama sudah tercatat}';

    protected $description = 'Mengirim email pengingat masa sewa berakhir ke penghuni pada H-7, H-3, dan H-1';

    public function handle(): int
    {
        $targetDays = $this->resolveTargetDays();
        if ($targetDays === []) {
            $this->info('Tidak ada milestone hari pengingat yang dipilih.');

            return self::SUCCESS;
        }

        $targetDates = array_map(
            fn (int $days): string => now()->startOfDay()->addDays($days)->toDateString(),
            $targetDays
        );

        $tenancies = Tenancy::with(['user', 'room'])
            ->where('status', Tenancy::STATUS_AKTIF)
            ->where(function ($query) use ($targetDates): void {
                foreach ($targetDates as $date) {
                    $query->orWhereDate('end_date', $date);
                }
            })
            ->orderBy('end_date')
            ->get();

        if ($tenancies->isEmpty()) {
            $this->info('Tidak ada kontrak aktif pada milestone H-'.implode(', H-', $targetDays).'.');

            return self::SUCCESS;
        }

        $hasColumns = Tenancy::hasReminderColumns();
        $force = (bool) $this->option('force');
        $sent = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($tenancies as $tenancy) {
            $daysLeft = $tenancy->daysLeft();
            if (! in_array($daysLeft, $targetDays, true)) {
                continue;
            }

            $reminderKey = $tenancy->end_date->toDateString().':H-'.$daysLeft;
            if (! $force && $hasColumns && $tenancy->last_reminder_key === $reminderKey) {
                $skipped++;

                continue;
            }

            $email = trim((string) ($tenancy->user?->email ?? ''));
            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skipped++;
                Log::warning('Pengingat masa sewa dilewati karena email penghuni tidak valid', [
                    'tenancy_id' => $tenancy->id,
                    'email' => $email,
                ]);

                continue;
            }

            try {
                Mail::to($email)->send(new RentExpiryReminderMail($tenancy, $daysLeft));

                if ($hasColumns) {
                    $tenancy->update([
                        'last_reminder_key' => $reminderKey,
                        'last_reminded_at' => now(),
                    ]);
                }

                $sent++;
                $this->info(sprintf(
                    'TERKIRIM H-%d: %s (%s), kamar %s',
                    $daysLeft,
                    $tenancy->user?->name ?? 'Penghuni',
                    $email,
                    $tenancy->room?->code ?? '-'
                ));
            } catch (\Throwable $e) {
                $failed++;
                Log::error('Gagal mengirim email pengingat masa sewa', [
                    'tenancy_id' => $tenancy->id,
                    'email' => $email,
                    'error' => $e->getMessage(),
                ]);
                $this->error('GAGAL kirim ke '.$email.': '.$e->getMessage());
            }
        }

        $this->info("Ringkasan pengingat: {$sent} terkirim, {$skipped} dilewati, {$failed} gagal.");

        return self::SUCCESS;
    }

    /**
     * @return list<int>
     */
    private function resolveTargetDays(): array
    {
        $singleDay = $this->option('hari');
        if ($singleDay !== null && $singleDay !== '') {
            return [max(0, (int) $singleDay)];
        }

        $parts = explode(',', (string) $this->option('milestone'));
        $days = [];
        foreach ($parts as $part) {
            $trimmed = trim($part);
            if ($trimmed === '' || ! is_numeric($trimmed)) {
                continue;
            }
            $value = (int) $trimmed;
            if ($value >= 0) {
                $days[] = $value;
            }
        }

        return array_values(array_unique($days));
    }
}
