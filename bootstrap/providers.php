<?php

use App\Providers\AppServiceProvider;
use App\Providers\AuditServiceProvider;
use App\Providers\LoginAuditProvider;

return [
    AppServiceProvider::class,
    AuditServiceProvider::class,
    LoginAuditProvider::class,
];
