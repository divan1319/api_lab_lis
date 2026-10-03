<?php

use App\Providers\AppServiceProvider;
use App\Providers\AuditServiceProvider;
use App\Providers\Filament\DashboardPanelProvider;
use App\Providers\LoginAuditProvider;

return [
    AppServiceProvider::class,
    AuditServiceProvider::class,
    DashboardPanelProvider::class,
    LoginAuditProvider::class,
];
