<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Apaga de vez os produtos que estão há mais de 30 dias na lixeira
Schedule::command('model:prune')->daily();

Schedule::command('estoque:avisar-estoque-baixo')->dailyAt('08:00')->timezone('America/Sao_Paulo');
