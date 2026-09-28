<?php

namespace App\Strategies\ItemCatalogo;

use App\Services\ItemCatalogoService;

class ItemCatalogoAutocomplete implements ItemCatalogoStrategy
{
    public function __construct(private readonly ItemCatalogoService $itemCatalogoService) {}

    public function apply(array $data)
    {
        return $this->itemCatalogoService->get(params: [
            ...$data,
            'paginado' => false,
            'maintenance' => false,
            'limit' => 20,
        ]);
    }
}
