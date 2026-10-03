<div class="space-y-3 {{ $level > 0 ? 'ml-2 pl-3 sm:ml-6 sm:pl-4 border-l-2 border-gray-100 dark:border-gray-800' : '' }}">
    @if($nodo->tipo === 'seccion')
        <div class="pt-2 pb-1 border-b border-gray-100 dark:border-gray-800 flex items-center gap-2">
            <x-filament::icon icon="heroicon-o-folder" class="w-4 h-4 shrink-0 text-sky-500" />
            <h4 class="font-bold text-xs uppercase tracking-wider text-gray-700 dark:text-gray-300">
                {{ $nodo->nombre }}
            </h4>
        </div>
    @else
        @php
            $tipoDato = $nodo->parametroConfig?->tipo_dato ?? 'numerico';
            $unidad = $nodo->parametroConfig?->unidad_medida;
        @endphp

        <!-- Parámetro de Resultado -->
        <div class="grid grid-cols-1 gap-2 items-center py-2 px-3 rounded-lg border border-gray-100 dark:border-gray-800/60 transition-colors hover:bg-gray-50 dark:hover:bg-gray-800/40 md:grid-cols-12 md:gap-4">
            <!-- Etiqueta y Referencia -->
            <div class="min-w-0 md:col-span-7">
                <div class="flex flex-wrap items-center gap-x-2">
                    <span class="text-sm font-semibold text-gray-900 dark:text-white">
                        {{ $nodo->nombre }}
                    </span>
                    @if($unidad)
                        <span class="text-xs text-gray-500 font-mono italic">
                            [{{ $unidad }}]
                        </span>
                    @endif
                </div>

                @if($nodo->parametroConfig?->rango_referencia_texto)
                    <p class="text-[11px] text-gray-500 italic mt-0.5">
                        Valores ref: {{ $nodo->parametroConfig->rango_referencia_texto }}
                    </p>
                @endif
            </div>

            <!-- Valor del Resultado -->
            <div class="md:col-span-5 md:flex md:justify-end">
                @if($soloLectura)
                    @php
                        $tieneValor = array_key_exists($nodo->id, $resultsForm) && filled($resultsForm[$nodo->id]);
                        $valor = $resultsForm[$nodo->id] ?? null;
                    @endphp

                    <p class="text-sm font-mono font-semibold text-gray-900 dark:text-white md:text-right">
                        @if(! array_key_exists($nodo->id, $resultsForm))
                            <span class="text-gray-400">—</span>
                        @elseif($tipoDato === 'booleano')
                            {{ $valor ? 'Positivo / Sí' : 'Negativo / No' }}
                        @elseif($tieneValor)
                            {{ $valor }}
                            @if($unidad)
                                <span class="text-xs font-normal text-gray-500">{{ $unidad }}</span>
                            @endif
                        @else
                            <span class="text-gray-400">—</span>
                        @endif
                    </p>

                @elseif($tipoDato === 'seleccion')
                    <x-filament::input.wrapper class="w-full md:max-w-xs">
                        <x-filament::input.select wire:model="resultsForm.{{ $nodo->id }}">
                            <option value="">-- Seleccionar --</option>
                            @if($nodo->parametroConfig?->opciones_seleccion)
                                @foreach($nodo->parametroConfig->opciones_seleccion as $opcion)
                                    <option value="{{ $opcion }}">{{ $opcion }}</option>
                                @endforeach
                            @endif
                        </x-filament::input.select>
                    </x-filament::input.wrapper>

                @elseif($tipoDato === 'booleano')
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <x-filament::input.checkbox wire:model="resultsForm.{{ $nodo->id }}" />
                        <span class="text-sm text-gray-700 dark:text-gray-300 font-medium">
                            {{ !empty($resultsForm[$nodo->id]) ? 'Positivo / Sí' : 'Negativo / No' }}
                        </span>
                    </label>

                @elseif($tipoDato === 'formula' || $tipoDato === 'numerico')
                    <x-filament::input.wrapper class="w-full md:max-w-xs" :suffix="$unidad">
                        <x-filament::input
                            type="number"
                            step="any"
                            wire:model="resultsForm.{{ $nodo->id }}"
                            :placeholder="$tipoDato === 'formula' ? 'Cálculo (Auto / Fx)' : '0.00'"
                            class="text-right font-mono"
                        />
                    </x-filament::input.wrapper>

                @else
                    <x-filament::input.wrapper class="w-full md:max-w-xs">
                        <x-filament::input
                            type="text"
                            wire:model="resultsForm.{{ $nodo->id }}"
                            placeholder="Observación o resultado..."
                        />
                    </x-filament::input.wrapper>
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
