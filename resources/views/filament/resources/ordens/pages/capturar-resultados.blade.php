<x-filament-panels::page>
    @php
        $estadoColor = match ($record->estado) {
            'pendiente' => 'gray',
            'asignada' => 'info',
            'en_proceso' => 'warning',
            'validada' => 'success',
            'entregada' => 'primary',
            'anulada' => 'danger',
            default => 'gray',
        };
    @endphp

    <div class="space-y-6">
        <!-- Tarjeta Informativa de la Orden y Paciente -->
        <div class="p-4 sm:p-5 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl shadow-xs">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <!-- Paciente -->
                <div class="flex min-w-0 items-start gap-3">
                    <div class="p-2 rounded-lg bg-sky-50 dark:bg-sky-950/50 text-sky-500 shrink-0">
                        <x-filament::icon icon="heroicon-o-user" class="w-5 h-5" />
                    </div>
                    <div class="min-w-0">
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
                <div class="flex min-w-0 items-start gap-3">
                    <div class="p-2 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-emerald-500 shrink-0">
                        <x-filament::icon icon="heroicon-o-identification" class="w-5 h-5" />
                    </div>
                    <div class="min-w-0">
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
                <div class="flex min-w-0 items-start gap-3">
                    <div class="p-2 rounded-lg bg-indigo-50 dark:bg-indigo-950/50 text-indigo-500 shrink-0">
                        <x-filament::icon icon="heroicon-o-beaker" class="w-5 h-5" />
                    </div>
                    <div class="min-w-0">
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
                <div class="flex min-w-0 items-start gap-3">
                    <div class="p-2 rounded-lg bg-purple-50 dark:bg-purple-950/50 text-purple-500 shrink-0">
                        <x-filament::icon icon="heroicon-o-banknotes" class="w-5 h-5" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total Orden</p>
                        <p class="text-sm font-bold text-gray-900 dark:text-white truncate">
                            ${{ number_format($record->total_neto, 2) }}
                        </p>
                        <div class="mt-1 flex">
                            <x-filament::badge :color="$estadoColor" size="sm">
                                {{ ucfirst(str_replace('_', ' ', $record->estado)) }}
                            </x-filament::badge>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Disposición Principal (Exámenes + Panel de Resultados) -->
        <div class="grid grid-cols-1 gap-6 items-start lg:grid-cols-12">

            <!-- Columna Izquierda: Lista de Exámenes de la Orden -->
            <div class="lg:col-span-4 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl shadow-xs overflow-hidden lg:sticky lg:top-20">
                <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-800">
                    <h3 class="font-bold text-sm text-gray-900 dark:text-white flex items-center gap-2">
                        <x-filament::icon icon="heroicon-o-clipboard-document-list" class="w-5 h-5 text-sky-500" />
                        <span>Exámenes de la Orden</span>
                    </h3>
                </div>

                <div class="p-3 space-y-2 max-h-80 overflow-y-auto lg:max-h-[calc(100vh-12rem)]">
                    @foreach($this->arbolExamenes as $item)
                        @if($item['tipo'] === 'perfil')
                            <div class="p-2 bg-gray-50/70 dark:bg-gray-800/40 rounded-lg space-y-2 border border-gray-100 dark:border-gray-800">
                                <div class="flex min-w-0 items-center gap-2 text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider">
                                    <x-filament::icon icon="heroicon-o-folder" class="w-4 h-4 shrink-0 text-sky-500" />
                                    <span class="truncate">{{ $item['nombre'] }}</span>
                                    <span class="text-[10px] text-gray-400 font-mono">({{ $item['codigo_interno'] }})</span>
                                </div>

                                <div class="ml-2 space-y-1 sm:ml-4">
                                    @foreach($item['children'] as $child)
                                        <button
                                            type="button"
                                            wire:click="selectExamen({{ $child['id'] }})"
                                            class="w-full text-left px-3 py-2 rounded-lg text-xs font-medium flex items-center justify-between gap-2 transition-colors
                                                {{ $selectedExamenId === $child['id'] ? 'bg-sky-500 text-white font-bold shadow-xs' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800' }}"
                                        >
                                            <span class="truncate">{{ $child['nombre'] }}</span>
                                            <span class="text-[10px] opacity-75 font-mono shrink-0">{{ $child['codigo_interno'] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <button
                                type="button"
                                wire:click="selectExamen({{ $item['id'] }})"
                                class="w-full text-left px-3 py-2.5 rounded-lg text-xs font-medium flex items-center justify-between gap-2 transition-colors
                                    {{ $selectedExamenId === $item['id'] ? 'bg-sky-500 text-white font-bold shadow-xs' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 border border-gray-100 dark:border-gray-800' }}"
                            >
                                <div class="flex min-w-0 items-center gap-2">
                                    <x-filament::icon icon="heroicon-o-beaker" class="w-4 h-4 shrink-0 text-emerald-500" />
                                    <span class="truncate">{{ $item['nombre'] }}</span>
                                </div>
                                <span class="text-[10px] opacity-75 font-mono shrink-0">{{ $item['codigo_interno'] }}</span>
                            </button>
                        @endif
                    @endforeach
                </div>
            </div>

            <!-- Columna Derecha: Resultados del Examen Seleccionado -->
            <div class="lg:col-span-8 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl shadow-xs overflow-hidden">
                @if(!$this->selectedExamen)
                    <div class="px-4 py-16 text-center space-y-3 sm:py-20">
                        <x-filament::icon icon="heroicon-o-beaker" class="w-12 h-12 mx-auto text-gray-300 dark:text-gray-600" />
                        <h4 class="text-base font-bold text-gray-800 dark:text-gray-200">Selecciona un examen de la lista</h4>
                        <p class="text-xs text-gray-500 max-w-sm mx-auto">
                            @if($soloLectura)
                                Haz clic en cualquiera de los exámenes para consultar sus resultados.
                            @else
                                Haz clic en cualquiera de los exámenes disponibles para capturar o actualizar sus analitos clínicos.
                            @endif
                        </p>
                    </div>
                @else
                    <!-- Cabecera del Examen Seleccionado -->
                    <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-800 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <h3 class="min-w-0 font-bold text-base text-gray-900 dark:text-white flex flex-wrap items-center gap-2">
                            <x-filament::icon icon="heroicon-o-beaker" class="w-5 h-5 shrink-0 text-emerald-500" />
                            <span>{{ $this->selectedExamen->nombre }}</span>
                            <span class="text-xs font-mono px-2 py-0.5 rounded-md bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400">
                                {{ $this->selectedExamen->codigo_interno }}
                            </span>
                        </h3>

                        @if(! $soloLectura || $puedeValidar)
                            <div class="flex flex-wrap items-center gap-2">
                                @unless($soloLectura)
                                    <x-filament::button wire:click="guardarResultados" color="primary" size="sm" icon="heroicon-o-check">
                                        Guardar Resultados
                                    </x-filament::button>
                                @endunless

                                @if($puedeValidar && $record->estado !== 'validada' && $record->estado !== 'entregada')
                                    <x-filament::button
                                        wire:click="finalizarOrden"
                                        wire:confirm="¿Confirmas que deseas validar y finalizar esta orden? Su estado cambiará a 'Validada'."
                                        color="success"
                                        size="sm"
                                        icon="heroicon-o-check-badge"
                                    >
                                        Finalizar y Validar Orden
                                    </x-filament::button>
                                @endif
                            </div>
                        @endif
                    </div>

                    <!-- Campos Dinámicos de la Estructura Técnica -->
                    <div class="p-4 space-y-4 sm:p-6">
                        @if($this->estructuraExamen->isEmpty())
                            <div class="py-12 text-center text-sm text-gray-400 italic">
                                @if($soloLectura)
                                    Este examen no tiene resultados para mostrar.
                                @else
                                    Este examen no tiene analitos configurados en el catálogo. Puedes configurarlos en el módulo de Catálogo de Análisis.
                                @endif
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
