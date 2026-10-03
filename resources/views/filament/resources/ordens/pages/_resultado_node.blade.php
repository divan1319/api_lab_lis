<div class="space-y-3 {{ $level > 0 ? 'ml-6 pl-4 border-l-2 border-gray-100 dark:border-gray-800' : '' }}">
    @if($nodo->tipo === 'seccion')
        <div class="pt-2 pb-1 border-b border-gray-100 dark:border-gray-800 flex items-center gap-2">
            <x-filament::icon icon="heroicon-o-folder" class="w-4 h-4 text-sky-500" />
            <h4 class="font-bold text-xs uppercase tracking-wider text-gray-700 dark:text-gray-300">
                {{ $nodo->nombre }}
            </h4>
        </div>
    @else
        <!-- Parámetro de Entrada de Resultado -->
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center py-2 px-3 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800/40 border border-gray-100 dark:border-gray-800/60 transition-colors">
            <!-- Etiqueta y Referencia -->
            <div class="md:col-span-6">
                <div class="flex items-center gap-2">
                    <span class="text-sm font-semibold text-gray-900 dark:text-white">
                        {{ $nodo->nombre }}
                    </span>
                    @if($nodo->parametroConfig?->unidad_medida)
                        <span class="text-xs text-gray-500 font-mono italic">
                            [{{ $nodo->parametroConfig->unidad_medida }}]
                        </span>
                    @endif
                </div>

                @if($nodo->parametroConfig?->rango_referencia_texto)
                    <p class="text-[11px] text-gray-500 italic mt-0.5">
                        Valores ref: {{ $nodo->parametroConfig->rango_referencia_texto }}
                    </p>
                @endif
            </div>

            <!-- Input Dinámico según Tipo de Dato -->
            <div class="md:col-span-6 flex justify-end">
                @php
                    $tipoDato = $nodo->parametroConfig?->tipo_dato ?? 'numerico';
                @endphp

                @if($tipoDato === 'seleccion')
                    <select
                        wire:model="resultsForm.{{ $nodo->id }}"
                        class="w-full max-w-xs text-sm rounded-lg border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white shadow-xs focus:ring-sky-500 focus:border-sky-500"
                    >
                        <option value="">-- Seleccionar --</option>
                        @if($nodo->parametroConfig?->opciones_seleccion)
                            @foreach($nodo->parametroConfig->opciones_seleccion as $opcion)
                                <option value="{{ $opcion }}">{{ $opcion }}</option>
                            @endforeach
                        @endif
                    </select>

                @elseif($tipoDato === 'booleano')
                    <label class="inline-flex items-center cursor-pointer">
                        <input
                            type="checkbox"
                            wire:model="resultsForm.{{ $nodo->id }}"
                            class="rounded border-gray-300 dark:border-gray-700 text-sky-600 shadow-xs focus:ring-sky-500 h-5 w-5"
                        >
                        <span class="ml-2 text-sm text-gray-700 dark:text-gray-300 font-medium">
                            {{ !empty($resultsForm[$nodo->id]) ? 'Positivo / Sí' : 'Negativo / No' }}
                        </span>
                    </label>

                @elseif($tipoDato === 'formula')
                    <div class="relative w-full max-w-xs">
                        <input
                            type="number"
                            step="any"
                            wire:model="resultsForm.{{ $nodo->id }}"
                            placeholder="Cálculo (Auto / Fx)"
                            class="w-full text-right text-sm font-mono rounded-lg border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/80 text-gray-900 dark:text-white shadow-xs focus:ring-sky-500 focus:border-sky-500 pr-12"
                        >
                        @if($nodo->parametroConfig?->unidad_medida)
                            <span class="absolute inset-y-0 right-3 flex items-center text-[10px] text-gray-400 font-mono pointer-events-none">
                                {{ $nodo->parametroConfig->unidad_medida }}
                            </span>
                        @endif
                    </div>

                @elseif($tipoDato === 'numerico')
                    <div class="relative w-full max-w-xs">
                        <input
                            type="number"
                            step="any"
                            wire:model="resultsForm.{{ $nodo->id }}"
                            placeholder="0.00"
                            class="w-full text-right text-sm font-mono rounded-lg border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white shadow-xs focus:ring-sky-500 focus:border-sky-500 pr-14"
                        >
                        @if($nodo->parametroConfig?->unidad_medida)
                            <span class="absolute inset-y-0 right-3 flex items-center text-[10px] text-gray-400 font-mono pointer-events-none">
                                {{ $nodo->parametroConfig->unidad_medida }}
                            </span>
                        @endif
                    </div>

                @else
                    <input
                        type="text"
                        wire:model="resultsForm.{{ $nodo->id }}"
                        placeholder="Observación o resultado..."
                        class="w-full max-w-xs text-sm rounded-lg border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white shadow-xs focus:ring-sky-500 focus:border-sky-500"
                    >
                @endif
            </div>
        </div>
    @endif

    <!-- Hijos Recursivos -->
    @if($nodo->children && $nodo->children->count())
        <div class="space-y-3 mt-2">
            @foreach($nodo->children as $hijo)
                @include('filament.resources.ordens.pages._resultado_node', ['nodo' => $hijo, 'level' => $level + 1])
            @endforeach
        </div>
    @endif
</div>
