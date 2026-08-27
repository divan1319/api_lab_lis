<?php

namespace App\Pipelines\Profile\Pipes;

use App\Pipelines\Profile\ProfileUpdatePayload;
use Closure;
use Illuminate\Support\Facades\Cache;

class ClearProfileCachePipe
{
    public function handle(ProfileUpdatePayload $payload, Closure $next): mixed
    {
        Cache::forget("user_data_{$payload->user->id}");

        return $next($payload);
    }
}
