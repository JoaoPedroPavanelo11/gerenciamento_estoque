<?php

use App\Providers\AppServiceProvider;
use App\Providers\AssistenteServiceProvider;
use App\Providers\ContaServiceProvider;
use App\Providers\EstoqueServiceProvider;

return [
    AppServiceProvider::class,
    EstoqueServiceProvider::class,
    ContaServiceProvider::class,
    AssistenteServiceProvider::class,
];
