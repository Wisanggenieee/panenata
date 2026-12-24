<?php

use Illuminate\Support\Facades\Schedule;

// AB-02, AB-07, AB-11. Kalau putaran sebelumnya belum selesai, putaran baru dilewati.
Schedule::command('panenata:batas-waktu')->everyMinute()->withoutOverlapping(10);

// AB-14: data yang sudah 30 hari dihapus baru hilang permanen.
Schedule::command('model:prune')->hourly();
