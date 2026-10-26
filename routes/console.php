<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// RN-11: el bloqueo de unidades dura minutos_bloqueo; se libera lo vencido cada minuto.
Schedule::command('adhesiones:liberar-reservas')->everyMinute()->withoutOverlapping();
