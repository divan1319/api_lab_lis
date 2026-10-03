<x-filament-panels::page>
    <div class="space-y-6 pb-12">
        <!-- Tarjeta Informativa de la Orden y Paciente -->
        <div class="p-5 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl shadow-xs">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                <!-- Paciente -->
                <div class="flex items-start gap-3">
                    <div class="p-2 rounded-lg bg-sky-50 dark:bg-sky-950/50 text-sky-500 shrink-0">
                        <x-filament::icon icon="heroicon-o-user" class="w-5 h-5" />
                    </div>
                    <div class="overflow-hidden">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Paciente</p>
                        <p class="text-sm font-bold text-gray-900 dark:text-white truncate">
                            {{ $record->paciente?->nombres }} {{ $record->paciente?->apellidos }}
                        </p>
                        <p class="text-xs text-gray-500 truncate">
                            DUI: {{ $record->paciente?->dui ?? 'N/A' }}
                        </p>
                    </div>
                </div>

                <!-- Contacto / Género -->
                <div class="flex items-start gap-3">
                    <div class="p-2 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-emerald-500 shrink-0">
                        <x-filament::icon icon="heroicon-o-identification" class="w-5 h-5" />
                    </div>
                    <div class="overflow-hidden">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Ficha</p>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white truncate">
                            Género: {{ $record->paciente?->genero === 'M' ? 'Masculino' : ($record->paciente?->genero === 'F' ? 'Femenino' : 'N/A') }}
                        </p>
                        <p class="text-xs text-gray-500 truncate">
                            Tel: {{ $record->paciente?->telefono ?? 'N/A' }}
                        </p>
                    </div>
                </div>

                <!-- Técnico Asignado -->
                <div class="flex items-start gap-3">
                    <div class="p-2 rounded-lg bg-indigo-50 dark:bg-indigo-950/50 text-indigo-500 shrink-0">
                        <x-filament::icon icon="heroicon-o-beaker" class="w-5 h-5" />
                    </div>
                    <div class="overflow-hidden">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Técnico Asignado</p>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white truncate">
                            {{ $record->tecnico?->name ?? 'Sin asignar' }}
                        </p>
                        <p class="text-xs text-gray-500 truncate">
                            Recepcionista: {{ $record->recepcionista?->name ?? 'N/A' }}
                        </p>
                    </div>
                </div>

                <!-- Estado y Total -->
                <div class="flex items-start gap-3">
                    <div class="p-2 rounded-lg bg-purple-50 dark:bg-purple-950/50 text-purple-500 shrink-0">
                        <x-filament::icon icon="heroicon-o-banknotes" class="w-5 h-5" />
                    </div>
                    <div class="overflow-hidden">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total Orden</p>
                        <p class="text-sm font-bold text-gray-900 dark:text-white truncate">
                            ${{ number_format($record->total_neto, 2) }}
                        </p>
                        <div class="mt-0.5">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium font-mono
                                {{ $record->estado === 'validada' ? 'bg-green-100 text-green-800 dark:bg-green-900/50 dark:text-green-300' :
                                   ($record->estado === 'entregada' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300' :
                                   ($record->estado === 'en_proceso' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300' : 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-300')) }}">
                                {{ ucfirst(str_replace('_', ' ', $record->estado)) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Disposición Principal (Árbol de Exámenes + Panel de Captura) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            
            <!-- Columna Izquierda: Lista de Exámenes de la Orden -->
            <div class="lg:col-span-4 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl shadow-xs overflow-hidden">
                <div class="p-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                    <h3 class="font-bold text-sm text-gray-900 dark:text-white flex items-center gap-2">
                        <x-filament::icon icon="heroicon-o-clipboard-document-list" class="w-5 h-5 text-sky-500" />
                        <span>Exámenes de la Orden</span>
                    </h3>
                </div>

                <div class="p-3 space-y-2">
                    @foreach($this->arbolExamenes as $item)
                        @if($item['tipo'] === 'perfil')
                            <div class="p-2 bg-gray-50/70 dark:bg-gray-800/40 rounded-lg space-y-2 border border-gray-100 dark:border-gray-800">
                                <div class="flex items-center gap-2 text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider">
                                    <x-filament::icon icon="heroicon-o-folder" class="w-4 h-4 text-sky-500" />
                                    <span>{{ $item['nombre'] }}</span>
                                    <span class="text-[10px] text-gray-400 font-mono">({{ $item['codigo_interno'] }})</span>
                                </div>

                                <div class="ml-4 space-y-1">
                                    @foreach($item['children'] as $child)
                                        <button
                                            type="button"
                                            wire:click="selectExamen({{ $child['id'] }})"
                                            class="w-full text-left px-3 py-2 rounded-lg text-xs font-medium flex items-center justify-between transition-colors
                                                {{ $selectedExamenId === $child['id'] ? 'bg-sky-500 text-white font-bold shadow-xs' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800' }}"
                                        >
                                            <span class="truncate">{{ $child['nombre'] }}</span>
                                            <span class="text-[10px] opacity-75 font-mono">{{ $child['codigo_interno'] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <button
                                type="button"
                                wire:click="selectExamen({{ $item['id'] }})"
                                class="w-full text-left px-3 py-2.5 rounded-lg text-xs font-medium flex items-center justify-between transition-colors
                                    {{ $selectedExamenId === $item['id'] ? 'bg-sky-500 text-white font-bold shadow-xs' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 border border-gray-100 dark:border-gray-800' }}"
                            >
                                <div class="flex items-center gap-2 truncate">
                                    <x-filament::icon icon="heroicon-o-beaker" class="w-4 h-4 text-emerald-500" />
                                    <span class="truncate">{{ $item['nombre'] }}</span>
                                </div>
                                <span class="text-[10px] opacity-75 font-mono ml-2">{{ $item['codigo_interno'] }}</span>
                            </button>
                        @endif
                    @endforeach
                </div>
            </div>

            <!-- Columna Derecha: Formulario de Resultados del Examen Seleccionado -->
            <div class="lg:col-span-8 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl shadow-xs overflow-hidden">
                @if(!$this->selectedExamen)
                    <div class="py-20 text-center space-y-3">
                        <x-filament::icon icon="heroicon-o-beaker" class="w-12 h-12 mx-auto text-gray-300 dark:text-gray-600" />
                        <h4 class="text-base font-bold text-gray-800 dark:text-gray-200">Selecciona un examen del panel izquierdo</h4>
                        <p class="text-xs text-gray-500 max-w-sm mx-auto">
                            Haz clic en cualquiera de los exámenes disponibles para capturar o actualizar sus analitos clínicos.
                        </p>
                    </div>
                @else
                    <!-- Cabecera del Examen Seleccionado -->
                    <div class="p-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                        <div>
                            <h3 class="font-bold text-base text-gray-900 dark:text-white flex items-center gap-2">
                                <x-filament::icon icon="heroicon-o-beaker" class="w-5 h-5 text-emerald-500" />
                                <span>{{ $this->selectedExamen->nombre }}</span>
                                <span class="text-xs font-mono px-2 py-0.5 rounded-md bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400">
                                    {{ $this->selectedExamen->codigo_interno }}
                                </span>
                            </h3>
                        </div>

                        <div class="flex items-center gap-2">
                            <x-filament::button wire:click="guardarResultados" color="primary" size="sm">
                                <x-filament::icon icon="heroicon-o-check" class="w-4 h-4 mr-1" />
                                Guardar Resultados
                            </x-filament::button>

                            @if($record->estado !== 'validada' && $record->estado !== 'entregada')
                                <x-filament::button
                                    wire:click="finalizarOrden"
                                    wire:confirm="¿Confirmas que deseas validar y finalizar esta orden? Su estado cambiará a 'Validada'."
                                    color="success"
                                    size="sm"
                                >
                                    <x-filament::icon icon="heroicon-o-check-badge" class="w-4 h-4 mr-1" />
                                    Finalizar y Validar Orden
                                </x-filament::button>
                            @endif
                        </div>
                    </div>

                    <!-- Campos Dinámicos de la Estructura Técnica -->
                    <div class="p-6 space-y-6">
                        @if($this->estructuraExamen->isEmpty())
                            <div class="py-12 text-center text-sm text-gray-400 italic">
                                Este examen no tiene analitos configurados en el catálogo. Puedes configurarlos en el módulo de Catálogo de Análisis.
                            </div>
                        @else
                            @foreach($this->estructuraExamen as $nodo)
                                @include('filament.resources.ordens.pages._resultado_node', ['nodo' => $nodo, 'level' => 0])
                            @endforeach
                        @endif
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-filament-panels::page>
