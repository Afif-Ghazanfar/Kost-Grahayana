<?php

use Illuminate\Support\Facades\Schedule;

// UC-24: penjadwal harian pengingat masa sewa ke email penghuni (H-7, H-3, H-1)
Schedule::command('kos:ingatkan-sewa --milestone=7,3,1')
    ->timezone('Asia/Jakarta')
    ->dailyAt('07:00');
