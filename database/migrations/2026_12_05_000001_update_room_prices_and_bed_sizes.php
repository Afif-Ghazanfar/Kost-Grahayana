<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rooms')) {
            return;
        }

        $bedByType = [
            'Kamar Mandi Luar' => 'Kasur 120x200',
            'Kamar Mandi Dalam' => 'Kasur 100x200',
        ];

        DB::table('rooms')
            ->whereIn('type', array_keys($bedByType))
            ->orderBy('id')
            ->get(['id', 'type', 'facilities'])
            ->each(function (object $room) use ($bedByType): void {
                $bedLabel = $bedByType[$room->type];
                $facilities = (string) ($room->facilities ?? '');
                $updatedFacilities = preg_replace('/Kasur\s+\d+x\d+/i', $bedLabel, $facilities);

                DB::table('rooms')
                    ->where('id', $room->id)
                    ->update([
                        'price' => 1600000,
                        'facilities' => $updatedFacilities ?? $facilities,
                    ]);
            });
    }

    public function down(): void
    {
        // No-op agar rollback tidak menimpa penyesuaian data kamar oleh admin.
    }
};
