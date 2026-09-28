<?php

namespace App\Factories;

use App\Strategies\ItemCatalogo\ItemCatalogoAll;
use App\Strategies\ItemCatalogo\ItemCatalogoAutocomplete;
use App\Strategies\ItemCatalogo\ItemCatalogoSearch;
use App\Strategies\ItemCatalogo\ItemCatalogoStrategy;
use App\Strategies\ItemCatalogo\ItemCatalogoTable;

class ItemCatalogoFactory
{
    public static function make(string $key): ItemCatalogoStrategy
    {
        return match ($key) {
            'table' => app(ItemCatalogoTable::class),
            'all' => app(ItemCatalogoAll::class),
            'search' => app(ItemCatalogoSearch::class),
            'autocomplete' => app(ItemCatalogoAutocomplete::class),
            default => throw new \Exception('Método no encontrado')
        };
    }
}
