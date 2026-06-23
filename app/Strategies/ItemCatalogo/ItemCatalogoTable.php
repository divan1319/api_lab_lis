<?php

namespace App\Strategies\ItemCatalogo;

use App\Services\ItemCatalogoService;
use App\Strategies\ItemCatalogo\ItemCatalogoStrategy;

class ItemCatalogoTable implements ItemCatalogoStrategy{

    public function __construct(private readonly ItemCatalogoService $itemCatalogoService){}

    public function apply(array $data)
    {
        return $this->itemCatalogoService->get(params:$data);
    }
}