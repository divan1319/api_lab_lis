<?php

namespace App\Filament\Resources\ItemCatalogos\Pages;

use App\Filament\Resources\ItemCatalogos\ItemCatalogoResource;
use App\Models\EstructuraExamen;
use App\Models\ItemCatalogo;
use App\Services\CatalogoTreeService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

/**
 * @property ItemCatalogo $record
 */
class GestionarEstructuraExamen extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ItemCatalogoResource::class;

    protected string $view = 'filament.resources.item-catalogos.pages.gestionar-estructura-examen';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        abort_unless($this->record->tipo === 'examen', 404);
    }

    public function getTitle(): string
    {
        return "Estructura Técnica: {$this->record->nombre} ({$this->record->codigo_interno})";
    }

    public function getTree()
    {
        return app(CatalogoTreeService::class)->getTree([
            'id' => $this->record->id,
            'paginado' => false,
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('crearSeccion')
                ->authorize('nodes.create')
                ->label('Nueva Sección')
                ->icon(Heroicon::OutlinedFolderPlus)
                ->color('primary')
                ->modalWidth(Width::TwoExtraLarge)
                ->schema([
                    Grid::make(['default' => 1, 'md' => 2])->schema([
                        TextInput::make('nombre')
                            ->label('Nombre de la Sección (ej. SEROLOGÍA, FORMULA BLANCA)')
                            ->required()
                            ->maxLength(150),
                        Select::make('parent_id')
                            ->label('Sección Padre (Opcional)')
                            ->options(fn () => EstructuraExamen::where('examen_id', $this->record->id)
                                ->where('tipo', 'seccion')
                                ->pluck('nombre', 'id'))
                            ->placeholder('Ninguna (Nivel Principal)')
                            ->nullable(),
                        TextInput::make('orden')
                            ->label('Orden de Aparición')
                            ->numeric()
                            ->default(0),
                    ]),
                ])
                ->action(function (array $data): void {
                    app(CatalogoTreeService::class)->store([
                        'nombre' => $data['nombre'],
                        'tipo' => 'seccion',
                        'parent_id' => $data['parent_id'] ?? null,
                        'orden' => $data['orden'] ?? 0,
                    ], $this->record->id);

                    Notification::make()
                        ->title('Sección creada exitosamente')
                        ->success()
                        ->send();
                }),

            Action::make('crearParametro')
                ->authorize('nodes.create')
                ->label('Nuevo Parámetro')
                ->icon(Heroicon::OutlinedPlusCircle)
                ->color('success')
                ->modalWidth(Width::ThreeExtraLarge)
                ->schema([
                    Grid::make(['default' => 1, 'md' => 2])->schema([
                        TextInput::make('nombre')
                            ->label('Nombre del Analito / Parámetro')
                            ->required()
                            ->maxLength(150),
                        Select::make('parent_id')
                            ->label('Sección Padre (Opcional)')
                            ->options(fn () => EstructuraExamen::where('examen_id', $this->record->id)
                                ->where('tipo', 'seccion')
                                ->pluck('nombre', 'id'))
                            ->placeholder('Ninguna (Nivel Principal)')
                            ->nullable(),
                        Select::make('tipo_dato')
                            ->label('Tipo de Dato')
                            ->options([
                                'numerico' => 'Numérico',
                                'texto' => 'Texto Libre',
                                'booleano' => 'Booleano (Positivo/Negativo o S/N)',
                                'seleccion' => 'Lista Desplegable (Opciones)',
                                'formula' => 'Fórmula Calculada',
                            ])
                            ->default('numerico')
                            ->live()
                            ->required(),
                        TextInput::make('unidad_medida')
                            ->label('Unidad de Medida (ej. mg/dL, mm/h)')
                            ->placeholder('mg/dL'),
                        TextInput::make('rango_referencia_texto')
                            ->label('Rango de Referencia (ej. 70.00 - 100.00)')
                            ->placeholder('Texto orientativo para el reporte'),
                        TagsInput::make('opciones_seleccion')
                            ->label('Opciones Disponibles')
                            ->placeholder('Escribe una opción y presiona Enter (ej: Positivo, Negativo)')
                            ->visible(fn (Get $get): bool => $get('tipo_dato') === 'seleccion'),
                        TextInput::make('formula')
                            ->label('Expresión de Fórmula')
                            ->placeholder('Ej: [GLU] * 0.1')
                            ->visible(fn (Get $get): bool => $get('tipo_dato') === 'formula'),
                        TextInput::make('decimales')
                            ->label('Decimales')
                            ->numeric()
                            ->default(2),
                        TextInput::make('orden')
                            ->label('Orden')
                            ->numeric()
                            ->default(0),
                    ]),
                ])
                ->action(function (array $data): void {
                    app(CatalogoTreeService::class)->store([
                        'nombre' => $data['nombre'],
                        'tipo' => 'parametro',
                        'parent_id' => $data['parent_id'] ?? null,
                        'orden' => $data['orden'] ?? 0,
                        'config' => [
                            'unidad_medida' => $data['unidad_medida'] ?? null,
                            'tipo_dato' => $data['tipo_dato'] ?? 'numerico',
                            'opciones_seleccion' => $data['opciones_seleccion'] ?? null,
                            'formula' => $data['formula'] ?? null,
                            'decimales' => $data['decimales'] ?? 2,
                            'rango_referencia_texto' => $data['rango_referencia_texto'] ?? null,
                        ],
                    ], $this->record->id);

                    Notification::make()
                        ->title('Parámetro creado exitosamente')
                        ->success()
                        ->send();
                }),

            Action::make('volver')
                ->label('Volver al Catálogo')
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(ItemCatalogoResource::getUrl('index')),
        ];
    }

    public function eliminarNodo(int $nodeId): void
    {
        Gate::authorize('nodes.delete');

        $node = EstructuraExamen::where('examen_id', $this->record->id)->findOrFail($nodeId);
        $node->delete();

        Notification::make()
            ->title('Nodo eliminado exitosamente')
            ->success()
            ->send();
    }
}
