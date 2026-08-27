<?php

namespace App\Strategies\ItemCatalogo;

use App\Http\Resources\ItemCatalogo\ItemCatalogoTableResource;
use App\Services\ItemCatalogoService;

class ItemCatalogoTable implements ItemCatalogoStrategy
{
    public function __construct(private readonly ItemCatalogoService $itemCatalogoService) {}

    public function apply(array $data)
    {
        $items = $this->itemCatalogoService->get(params: $data);

        return $items->through(fn ($item) => (new ItemCatalogoTableResource($item)));
    }
}
