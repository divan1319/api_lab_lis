<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Tarjeta Informativa del Examen -->
        <div class="p-5 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <span>{{ $record->nombre }}</span>
                        <span class="text-xs px-2 py-0.5 rounded-md font-mono bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400 border border-sky-200 dark:border-sky-800">
                            {{ $record->codigo_interno }}
                        </span>
                    </h2>
                    <p class="text-xs text-gray-500 mt-1">
                        Categoría: <span class="font-medium text-gray-700 dark:text-gray-300">{{ $record->categoriaItemCatalogo?->nombre ?? 'Sin Categoría' }}</span>
                        &bull; Precio: <span class="font-semibold text-emerald-600 dark:text-emerald-400">${{ number_format($record->precio, 2) }}</span>
                    </p>
                </div>
                <div class="max-w-md text-xs text-gray-400 italic">
                    Define la jerarquía de secciones, analitos y parámetros clínicos que los técnicos completarán al analizar las muestras.
                </div>
            </div>
        </div>

        <!-- Renderizado del Árbol Técnico -->
        @php
            $tree = $this->getTree();
        @endphp

        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl shadow-xs p-4 sm:p-6">
            @if($tree->isEmpty())
                <div class="py-16 text-center space-y-3">
                    <x-filament::icon icon="heroicon-o-square-3-stack-3d" class="w-12 h-12 mx-auto text-gray-300 dark:text-gray-600" />
                    <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300">Este examen no tiene parámetros configurados aún</h3>
                    <p class="text-xs text-gray-500 max-w-md mx-auto">
                        Comienza agregando una sección (ej. "HEMOGRAMA") o un parámetro analítico directo (ej. "Glucosa en Ayunas").
                    </p>
                </div>
            @else
                <div class="space-y-4">
                    @foreach($tree as $node)
                        @include('filament.resources.item-catalogos.pages._tree_node', ['node' => $node, 'level' => 0])
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
