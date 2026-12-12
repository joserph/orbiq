<?php

namespace App\Filament\Resources\Loads\Pages;

use App\Filament\Resources\Loads\LoadResource;
use App\Models\Company;
use App\Models\Load;
use App\Models\LoadCoordination;
use App\Models\MasterInvoice as MasterInvoiceModel;
use App\Models\MasterInvoiceItem;
use App\Services\MasterInvoiceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

class MasterInvoice extends Page
{
    use InteractsWithRecord;

    protected static string $resource = LoadResource::class;

    protected string $view = 'filament.resources.loads.pages.master-invoice';

    public ?array $data = [];

    public ?MasterInvoiceModel $masterInvoice = null;

    public ?int $editingItemId = null;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->masterInvoice = $this->getMasterInvoice();
        
        // $this->masterInvoice = MasterInvoiceModel::query()
        //     ->where('load_id', $this->record->id)
        //     ->with('items.client', 'items.farm', 'items.flowerVariety')
        //     ->first();

        $this->data = [
            'invoice' => $this->masterInvoice?->invoice,
            'date' => $this->masterInvoice?->date?->format('Y-m-d'),
            'carrier' => $this->masterInvoice?->carrier
                ?? $this->record->carrier,
            'logistics_company_id' =>
                $this->masterInvoice?->logistics_company_id
                ?? $this->record->logistics_company_id,
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->schema([
                TextInput::make('invoice')
                    ->label('N.º de Factura')
                    ->required(),

                DatePicker::make('date')
                    ->label('Fecha')
                    ->required(),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            // Action::make('downloadMasterInvoice')
            //     ->label('PDF Master Invoice')
            //     ->icon('heroicon-o-arrow-down-on-square')
            //     ->color('success')
            //     ->visible(fn () => $this->masterInvoice),
            Action::make('pdf')
                ->label('PDF Master Invoice')
                ->icon('heroicon-o-document-arrow-down')
                ->color('success')
                ->visible(fn () => $this->masterInvoice)
                ->url(fn () => route('loads.master-invoice.pdf', [
                    'record' => $this->record->id,
                ]))
                ->openUrlInNewTab(),
            Action::make('pdf')
                ->label('PDF Comercial Invoice')
                ->icon('heroicon-o-document-arrow-down')
                ->color('success')
                ->visible(fn () => $this->masterInvoice)
                ->url(fn () => route('loads.comercial-invoice.pdf', [
                    'record' => $this->record->id,
                ]))
                ->openUrlInNewTab(),
            Action::make('pdf')
                ->label('PDF Shipment Confirmation')
                ->icon('heroicon-o-document-arrow-down')
                ->color('success')
                ->visible(fn () => $this->masterInvoice)
                ->url(fn () => route('loads.shipment-confirmation.pdf', [
                    'record' => $this->record->id,
                ]))
                ->openUrlInNewTab(),
            Action::make('createMaster')
                ->label('Crear Master')
                ->icon('heroicon-o-document-plus')
                ->color('success')
                ->visible(fn () => ! $this->masterInvoice)
                ->modalHeading('Crear Master Invoice')
                ->modalSubmitActionLabel('Crear Master')
                ->schema([
                    TextInput::make('invoice')
                        ->label('N.º de Factura')
                        ->required(),

                    DatePicker::make('date')
                        ->label('Fecha')
                        ->required(),
                ])
                ->action(function (array $data): void {

                    $load = $this->record;

                    $master = app(MasterInvoiceService::class)
                        ->create($load, $data);

                    $this->masterInvoice = $master;

                    Notification::make()
                        ->title('Master Invoice creada correctamente')
                        ->success()
                        ->send();
                }),
            Action::make('editHeader')
                ->label('Editar cabecera')
                ->icon('heroicon-o-pencil-square')
                ->color('primary')
                ->modalHeading('Cabecera Master Invoice')
                ->modalSubmitActionLabel('Guardar cabecera')
                ->modalCancelActionLabel('Cancelar')
                ->visible(fn (): bool => $this->masterInvoice !== null)
                ->schema([
                    TextInput::make('load_number')
                        ->label('N° Carga')
                        ->default(fn () => $this->record->id)
                        ->disabled()
                        ->dehydrated(false),

                    TextInput::make('bl')
                        ->label('BL')
                        ->default(fn () => $this->record->bl)
                        ->disabled()
                        ->dehydrated(false),

                    TextInput::make('my_company')
                        ->label('Mi Empresa')
                        ->default(fn () => Company::first()?->name)
                        ->disabled()
                        ->dehydrated(false),

                    Select::make('logistics_company_id')
                        ->label('Empresa de Logística')
                        ->options(
                            \App\Models\LogisticsCompany::query()
                                ->orderBy('name')
                                ->pluck('name', 'id')
                        )
                        ->required()
                        ->searchable(),

                    TextInput::make('invoice')
                        ->label('N° de Factura')
                        ->maxLength(255),

                    TextInput::make('carrier')
                        ->label('Carrier')
                        ->maxLength(255),

                    DatePicker::make('date')
                        ->label('Fecha')
                        ->native(false)
                        ->displayFormat('d/m/Y'),
                ])
                ->fillForm(fn () => [
                    'load_number' => $this->record->id,
                    'bl' => $this->record->bl,
                    'my_company' => Company::first()?->name,
                    'logistics_company_id' =>
                        $this->masterInvoice?->logistics_company_id
                        ?? $this->record->logistics_company_id,
                    'invoice' => $this->masterInvoice?->invoice,
                    'carrier' => $this->masterInvoice?->carrier
                        ?? $this->record->carrier,
                    'date' => $this->masterInvoice?->date,
                ])
                ->action(function (array $data): void {
                    $company = Company::first();

                    $this->masterInvoice = MasterInvoiceModel::updateOrCreate(
                        ['load_id' => $this->record->id],
                        [
                            'my_company_id' => $company?->id,
                            'logistics_company_id' =>
                                $data['logistics_company_id'],
                            'bl' => $this->record->bl,
                            'carrier' => $data['carrier'],
                            'invoice' => $data['invoice'],
                            'date' => $data['date'],
                            'user_id' => auth()->id(),
                            'updated_by' => auth()->id(),
                        ]
                    );

                    Notification::make()
                        ->success()
                        ->title('Master Invoice guardada')
                        ->send();

                    $this->dispatch('$refresh');
                }),
        ];
    }

    public function getMasterInvoice()
    {
        return $this->record
            ->masterInvoice()
            ->with([
                'items' => function ($query) {
                    // Hacemos join para poder ordenar por el nombre de la finca
                    $query->join('farms', 'farms.id', '=', 'master_invoice_items.farm_id')
                        ->orderBy('farms.name', 'ASC')
                        // Importante: seleccionar solo las columnas de la tabla items
                        // para no sobreescribir el ID del modelo Item con el de Farm.
                        ->select('master_invoice_items.*'); 
                },
                'items.client',
                'items.farm',
                'items.flowerVariety',
            ])
            ->first();
    }

    public function boot(): void
    {
        FilamentAsset::register([
            Css::make(
                'master-invoice',
                asset('css/master-invoice.css')
            ),
        ]);
    }

    public function getCompany()
    {
        return Company::firstOrFail();
    }

    public function getLoad()
    {
        return Load::where('id', $this->record->id)->first();
    }

    public array $itemForm = [];
    
    public function openEditItem(int $id): void
    {
        $this->masterInvoice = $this->getMasterInvoice();
        $item = MasterInvoiceItem::where('master_invoice_id', $this->masterInvoice->id)
            ->findOrFail($id);

        $this->editingItemId = $item->id;

        $this->itemForm = [
            'client_id' => $item->client_id,
            'farm_id' => $item->farm_id,
            'flower_variety_id' => $item->flower_variety_id,
            'hawb' => $item->hawb,
            'fb' => $item->fb,
            'hb' => $item->hb,
            'qb' => $item->qb,
            'eb' => $item->eb,
            'db' => $item->db,
            'stems' => $item->stems,
            'stems_p_bunches' => $item->stems_p_bunches,
            'price' => $item->price,
        ];

        // $this->dispatch('open-modal', id: 'edit-master-invoice-item');
        $this->masterInvoice = $this->getMasterInvoice();
    }


    public function itemEditSchema(Schema $schema): Schema
    {
        $calculate = function (Get $get, Set $set): void {
            $fb = (float) ($get('fb') ?? 0);
            $hb = (float) ($get('hb') ?? 0);
            $qb = (float) ($get('qb') ?? 0);
            $eb = (float) ($get('eb') ?? 0);
            $db = (float) ($get('db') ?? 0);

            $stems = (float) ($get('stems') ?? 0);
            $stemsPerBunch = (float) ($get('stems_p_bunches') ?? 0);
            $price = (float) ($get('price') ?? 0);

            $set('pieces', $fb + $hb + $qb + $eb + $db);

            $set('fulls',
                $fb + ($hb * 0.5) + ($qb * 0.25)
                + ($eb * 0.125) + ($db * 0.0625)
            );

            $set('bunches', $stems / $stemsPerBunch);

            $set('total', $stems * $price);
            // $set('price', $stems * $price);
        };

        return $schema
            ->statePath('data')
            ->components([
                Select::make('client_id')
                    ->label('Cliente')
                    ->options(\App\Models\Client::orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->required(),

                Select::make('farm_id')
                    ->label('Finca')
                    ->options(\App\Models\Farm::orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->required(),

                Select::make('flower_variety_id')
                    ->label('Variedad')
                    ->options(\App\Models\FlowerVariety::orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->required(),

                TextInput::make('hawb')
                    ->label('HAWB'),

                Grid::make(5)
                    ->schema(
                        collect($this->getActiveBoxTypes())
                            ->filter()
                            ->keys()
                            ->map(fn (string $field) => TextInput::make($field)
                                ->label(strtoupper($field))
                                ->numeric()
                                ->minValue(0)
                                ->default(0)
                                ->live()
                                ->afterStateUpdated(function (Get $get, Set $set) use ($calculate): void {
                                    $calculate($get, $set);
                                })
                                ->required()
                            )
                            ->all()
                    ),
                Select::make('stems_p_bunches')
                    ->label('Stems por bunch')
                    ->options([
                        1 => '1',
                        5 => '5',
                        6 => '6',
                        7 => '7',
                        8 => '8',
                        9 => '9',
                        10 => '10',
                        12 => '12',
                        25 => '25',
                    ])
                    ->default(25)
                    ->live()
                    ->afterStateUpdated(function (Get $get, Set $set) use ($calculate): void {
                        $calculate($get, $set);
                    })
                    ->required(),

                TextInput::make('stems')
                    ->label('Stems')
                    ->numeric()
                    ->live()
                    ->afterStateUpdated(function (Get $get, Set $set) use ($calculate): void {
                        $calculate($get, $set);
                    })
                    ->required(),

                

                TextInput::make('price')
                    ->label('Precio')
                    ->prefix('$')
                    ->inputMode('decimal')
                    ->step('0.0001')
                    ->live(debounce: 500)
                    ->afterStateUpdated($calculate)
                    ->required(),

                Grid::make(4)->schema([
                    TextInput::make('pieces')
                        ->label('Pieces')
                        ->readOnly(),

                    TextInput::make('fulls')
                        ->label('Fulls')
                        ->readOnly(),

                    TextInput::make('bunches')
                        ->label('Bunches')
                        ->readOnly(),

                    TextInput::make('total')
                        ->label('Total')
                        ->prefix('$')
                        ->readOnly()
                        ->formatStateUsing(fn ($state) => number_format((float) $state, 2, '.', ',')),
                ]),
            ]);
    }

    public function createItemAction(): Action
    {
        return Action::make('createItem')
            ->label('Nuevo ítem')
            ->icon('heroicon-o-plus')
            ->color('info')
            ->modalHeading('Crear ítem Master Invoice')
            ->modalWidth('5xl')
            ->schema(fn (Schema $schema) => $this->itemEditSchema($schema))
            ->action(function (array $data): void {

                // No enviar columnas calculadas por MySQL
                unset(
                    $data['bunches'],
                    $data['pieces'],
                    $data['fulls'],
                    $data['total'],
                );

                // Crear nuevo ítem
                MasterInvoiceItem::create([
                    ...$data,
                    'master_invoice_id' => $this->masterInvoice->id,
                    'load_id' => $this->record->id,
                    'created_by' => auth()->id(),
                    'updated_by' => auth()->id(),
                ]);

                // Recargar Master Invoice conservando el orden por finca
                $this->masterInvoice = $this->getMasterInvoice();

                Notification::make()
                    ->title('Ítem creado correctamente')
                    ->success()
                    ->send();
            });
    }


    public function editItemAction(): Action
    {
        return Action::make('editItem')
            ->label('Editar')
            // ->outlined()
            ->icon('heroicon-o-pencil-square')
            ->modalHeading('Editar ítem Master Invoice')
            ->modalWidth('5xl')
            ->schema(fn (Schema $schema) => $this->itemEditSchema($schema))
            ->fillForm(function (array $arguments): array {
                $item = MasterInvoiceItem::query()
                    ->where('master_invoice_id', $this->masterInvoice->id)
                    ->findOrFail($arguments['itemId']);

                return [
                    ...$item->only([
                        'client_id',
                        'farm_id',
                        'flower_variety_id',
                        'hawb',
                        'fb',
                        'hb',
                        'qb',
                        'eb',
                        'db',
                        'stems',
                        'stems_p_bunches',
                        'price',
                    ]),

                    'pieces' => $item->pieces,
                    'fulls' => $item->fulls,
                    'bunches' => $item->bunches,
                    'total' => $item->total,
                ];
            })
            ->action(function (array $data, array $arguments): void {
                $item = MasterInvoiceItem::query()
                    ->where('master_invoice_id', $this->masterInvoice->id)
                    ->findOrFail($arguments['itemId']);
                
                // No enviar columnas calculadas por MySQL
                unset(
                    $data['bunches'],
                    $data['pieces'],
                    $data['fulls'],
                    $data['total'],
                );

                $item->update([
                    ...$data,
                    'updated_by' => auth()->id(),
                ]);

                // $this->masterInvoice = $this->getMasterInvoice();

                // $this->dispatch('$refresh');
                $this->masterInvoice = $this->getMasterInvoice();

                Notification::make()
                    ->title('Ítem actualizado correctamente')
                    ->success()
                    ->send();
            });
    }

    public function closeEditItem(): void
    {
        $this->editingItemId = null;
        $this->itemForm = [];
        // $this->dispatch('close-modal', id: 'edit-master-invoice-item');
        $this->masterInvoice = $this->getMasterInvoice();
    }

    public function updateItem(): void
    {
        $rules = [
            'itemForm.client_id' => ['required', 'exists:clients,id'],
            'itemForm.farm_id' => ['required', 'exists:farms,id'],
            'itemForm.flower_variety_id' => ['required', 'exists:flower_varieties,id'],
            'itemForm.hawb' => ['required', 'string', 'max:255'],
            'itemForm.stems_p_bunches' => ['required', 'integer', 'min:1'],
            'itemForm.stems' => ['required', 'integer', 'min:0'],
            'itemForm.price' => ['required', 'numeric', 'min:0'],
        ];

        foreach ($this->getActiveBoxTypes() as $field => $active) {
            if ($active) {
                $rules["itemForm.$field"] = ['required', 'integer', 'min:0'];
            }
        }

        $data = $this->validate($rules);

        $item = MasterInvoiceItem::findOrFail($this->editingItemId);

        $item->update([
            ...$data['itemForm'],
            'update_user' => auth()->id(),
        ]);

        $this->closeEditItem();

        $this->dispatch('close-modal', id: 'edit-master-invoice-item');

        Notification::make()
            ->title('Item actualizado correctamente')
            ->success()
            ->send();
    }

    public function getActiveBoxTypes(): array
    {
        $load = $this->record;

        return [
            'fb' => (bool) $load->fb_status,
            'hb' => (bool) $load->hb_status,
            'qb' => (bool) $load->qb_status,
            'eb' => (bool) $load->eb_status,
            'db' => (bool) $load->db_status,
        ];
    }

    public function getTitle(): string
    {
        return 'Master Invoice';
    }

    public function saveHeader(): void
    {
        $this->validate([
            'data.invoice' => ['nullable', 'string', 'max:255'],
            'data.date' => ['nullable', 'date'],
            'data.carrier' => ['nullable', 'string', 'max:255'],
            'data.logistics_company_id' => ['required', 'exists:logistics_companies,id'],
        ]);

        $company = Company::query()->first();

        $this->masterInvoice = MasterInvoiceModel::updateOrCreate(
            ['load_id' => $this->record->id],
            [
                'my_company_id' => $company?->id,
                'logistics_company_id' => $this->data['logistics_company_id'],
                'bl' => $this->record->bl,
                'carrier' => $this->data['carrier'],
                'invoice' => $this->data['invoice'],
                'date' => $this->data['date'],
                'user_id' => auth()->id(),
                'updated_by' => auth()->id(),
            ]
        );

        Notification::make()
            ->success()
            ->title('Master Invoice guardada')
            ->send();
    }

    public function getPiecesComparison(): array
    {
        // Si todavía no existe una Master Invoice, el total es 0.
        $masterPieces = 0;

        if ($this->masterInvoice) {
            $masterPieces = (int) MasterInvoiceItem::query()
                ->where('master_invoice_id', $this->masterInvoice->id)
                ->sum('pieces');
        }

        // Total de piezas recibidas en las coordinaciones marítimas.
        $coordinationPieces = (int) LoadCoordination::query()
            ->where('load_id', $this->record->id)
            ->sum('pieces_r');

        $difference = $masterPieces - $coordinationPieces;

        return [
            'master' => $masterPieces,
            'coordination' => $coordinationPieces,
            'difference' => $difference,
            'status' => match (true) {
                $difference > 0 => 'more',
                $difference < 0 => 'less',
                default => 'match',
            },
        ];
    }

    // public function getPiecesComparison(): array
    // {
    //     $masterPieces = (int) MasterInvoiceItem::query()
    //         ->where('master_invoice_id', $this->masterInvoice->id)
    //         ->sum('pieces');

    //     $coordinationPieces = (int) LoadCoordination::query()
    //         ->where('load_id', $this->record->id)
    //         ->sum('pieces_r');

    //     $difference = $masterPieces - $coordinationPieces;

    //     return [
    //         'master' => $masterPieces,
    //         'coordination' => $coordinationPieces,
    //         'difference' => $difference,
    //         'status' => match (true) {
    //             $difference > 0 => 'more',
    //             $difference < 0 => 'less',
    //             default => 'match',
    //         },
    //     ];
    // }


    public function deleteItemAction(): Action
    {
        return Action::make('deleteItem')
            ->label('Eliminar')
            // ->badge()
            // ->outlined()
            // ->button()
            // ->iconButton()
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->modalHeading('Eliminar ítem Master Invoice')
            ->modalDescription('¿Estás seguro de que deseas eliminar este ítem? Esta acción no se puede deshacer.')
            ->modalSubmitActionLabel('Sí, eliminar')
            ->requiresConfirmation()
            ->action(function (array $arguments): void {

                $item = MasterInvoiceItem::query()
                    ->where('master_invoice_id', $this->masterInvoice->id)
                    ->where('load_id', $this->record->id)
                    ->findOrFail($arguments['itemId']);

                $item->delete();

                // Recargar Master Invoice
                $this->masterInvoice = $this->getMasterInvoice();

                Notification::make()
                    ->title('Ítem eliminado correctamente')
                    ->success()
                    ->send();
            });
    }

    public function downloadMasterInvoiceAction(): Action
    {
        return Action::make('downloadMasterInvoice')
            ->label('PDF Master Invoice')
            ->icon('heroicon-o-document-arrow-down')
            ->color('success')
            ->action(function () {

                $masterInvoice = $this->getMasterInvoice();

                $items = MasterInvoiceItem::query()
                    ->where('master_invoice_id', $masterInvoice->id)
                    ->with([
                        'client',
                        'farm',
                        'flowerVariety',
                    ])
                    ->join('farms', 'farms.id', '=', 'master_invoice_items.farm_id')
                    ->orderBy('farms.name', 'ASC')
                    ->select('master_invoice_items.*')
                    ->get();

                $company = Company::first();

                $pdf = Pdf::loadView('pdf.master-invoice', [
                    'load' => $this->record,
                    'masterInvoice' => $masterInvoice,
                    'items' => $items,
                    'company' => $company,
                ])
                    ->setPaper('a4', 'landscape');

                return response()->streamDownload(
                    fn () => print($pdf->output()),
                    'Master-Invoice-' . $this->record->id . '.pdf'
                );
            });
    }


}
