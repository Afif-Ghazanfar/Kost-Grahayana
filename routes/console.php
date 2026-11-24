<?php

use Illuminate\Support\Facades\Schedule;

// UC-24: penjadwal harian pengingat masa sewa H-7
Schedule::command('kos:ingatkan-sewa --hari=7')->dailyAt('07:00');
