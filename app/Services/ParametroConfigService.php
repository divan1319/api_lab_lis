<?php

namespace App\Services;

use App\Models\ParametroConfig;

class ParametroConfigService
{
    public function store(array $data)
    {
        return ParametroConfig::query()->create($data);
    }

    public function update(int $parametroConfigId, array $data)
    {
        $parametroConfig = ParametroConfig::findOrFail($parametroConfigId);
        $parametroConfig->update($data);

        return $parametroConfig;
    }
}
