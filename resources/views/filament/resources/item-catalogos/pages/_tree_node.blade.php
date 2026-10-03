<div class="space-y-2 {{ $level > 0 ? 'ml-2 pl-3 sm:ml-6 sm:pl-4 border-l-2 border-gray-100 dark:border-gray-800' : '' }}">
    <div class="flex items-start justify-between gap-3 p-3 rounded-lg border {{ $node->tipo === 'seccion' ? 'bg-gray-50/75 dark:bg-gray-800/40 border-gray-200 dark:border-gray-700/60' : 'bg-white dark:bg-gray-900 border-gray-100 dark:border-gray-800 hover:border-gray-300 dark:hover:border-gray-700' }} transition-colors">
        
        <div class="flex min-w-0 items-start gap-3">
            @if($node->tipo === 'seccion')
                <x-filament::icon icon="heroicon-o-folder" class="w-5 h-5 text-sky-500 shrink-0" />
                <div>
                    <span class="font-bold text-xs uppercase tracking-wider text-gray-800 dark:text-gray-200">
                        {{ $node->nombre }}
                    </span>
                    <span class="text-[10px] text-gray-400 font-mono ml-2">#orden: {{ $node->orden }}</span>
                </div>
            @else
                <x-filament::icon icon="heroicon-o-beaker" class="w-4 h-4 text-emerald-500 shrink-0" />
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <span class="font-semibold text-sm text-gray-900 dark:text-white">
                            {{ $node->nombre }}
                        </span>
                        @if($node->parametroConfig)
                            <span class="text-[10px] px-1.5 py-0.5 rounded font-mono font-medium bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300">
                                {{ ucfirst($node->parametroConfig->tipo_dato) }}
                            </span>
                            @if($node->parametroConfig->unidad_medida)
                                <span class="text-[11px] text-gray-500 font-mono italic">
                                    [{{ $node->parametroConfig->unidad_medida }}]
                                </span>
                            @endif
                        @endif
                    </div>

                    @if($node->parametroConfig?->rango_referencia_texto)
                        <p class="text-xs text-gray-500 mt-0.5 italic">
                            Ref: {{ $node->parametroConfig->rango_referencia_texto }}
                        </p>
                    @endif

                    @if($node->parametroConfig?->tipo_dato === 'formula' && $node->parametroConfig->formula)
                        <p class="text-xs text-blue-500 font-mono mt-0.5">
                            fx: {{ $node->parametroConfig->formula }}
                        </p>
                    @endif

                    @if($node->parametroConfig?->opciones_seleccion)
                        <div class="flex flex-wrap gap-1 mt-1">
                            @foreach($node->parametroConfig->opciones_seleccion as $opt)
                                <span class="text-[10px] bg-sky-50 dark:bg-sky-950 text-sky-600 dark:text-sky-400 px-1.5 py-0.2 rounded border border-sky-100 dark:border-sky-900">
                                    {{ $opt }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <!-- Acciones del Nodo -->
        @can('nodes.delete')
            <div class="flex shrink-0 items-center gap-2">
                <button
                    type="button"
                    wire:click="eliminarNodo({{ $node->id }})"
                    wire:confirm="¿Estás seguro de que deseas eliminar este nodo? Si es una sección, sus analitos y subsecciones también se eliminarán."
                    class="p-1 rounded-md text-red-500 hover:bg-red-50 dark:hover:bg-red-950/40 transition-colors"
                    title="Eliminar nodo"
                >
                    <x-filament::icon icon="heroicon-o-trash" class="w-4 h-4" />
                </button>
            </div>
        @endcan
    </div>

    <!-- Hijos recursivos -->
    @if($node->children && $node->children->count())
        <div class="space-y-2 mt-2">
            @foreach($node->children as $child)
                @include('filament.resources.item-catalogos.pages._tree_node', ['node' => $child, 'level' => $level + 1])
            @endforeach
        </div>
    @endif
</div>
