<?php

namespace App\Filament\Resources\Loads\Actions;

use App\Models\LoadCoordination;
use App\Models\Pallet;
use App\Models\PalletDetail;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreatePalletDetailAction
{
    public static function make($page): Action
    {
        $load = $page->record;

        $boxFields = [];

        foreach (['fb' => 'FB', 'hb' => 'HB', 'qb' => 'QB', 'eb' => 'EB', 'db' => 'DB'] as $box => $label) {
            if ($load->{$box . '_status'}) {
                $boxFields[] = TextInput::make($box)
                    ->label($label)
                    ->numeric()
                    ->default(0)
                    ->minValue(0)
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (Get $get, Set $set): void {
                        $set('total', collect(['fb', 'hb', 'qb', 'eb', 'db'])
                            ->sum(fn ($field) => (int) ($get($field) ?? 0)));
                    });
            }
        }

        return Action::make('createPalletDetail')
            ->label('Agregar coordinación')
            ->modalHeading(fn (array $arguments) => 'Paleta ' . (Pallet::find($arguments['palletId'] ?? null)?->number ?? ''))
            ->modalWidth('5xl')
            ->schema([
                Section::make()
                    ->schema([
                        // Select::make('farm_id')
                        //     ->label('Finca')
                        //     ->placeholder('Seleccione finca')
                        //     ->options(
                        //         LoadCoordination::query()
                        //             ->where('load_id', $load->id)
                        //             ->with('farm')
                        //             ->get()
                        //             ->filter(fn ($coordination) => $coordination->farm)
                        //             ->unique('farm_id')
                        //             ->mapWithKeys(fn ($coordination) => [
                        //                 $coordination->farm_id => $coordination->farm->name,
                        //             ])
                        //             ->toArray()
                        //     )
                        //     ->searchable()
                        //     ->required()
                        //     ->live()
                        //     ->afterStateUpdated(fn (Set $set) => $set('client_id', null)),
                        Select::make('farm_id')
                            ->label('Finca')
                            ->placeholder('Seleccione finca')
                            ->options(
                                LoadCoordination::query()
                                    ->where('load_id', $load->id)
                                    ->with('farm')
                                    ->get()
                                    ->filter(fn ($coordination) => $coordination->farm)
                                    ->unique('farm_id')
                                    ->mapWithKeys(fn ($coordination) => [
                                        $coordination->farm_id =>
                                            $coordination->farm->name
                                            . ' | '
                                            . ($coordination->farm->trade_name ?: 'Sin Trade Name'),
                                    ])
                                    ->toArray()
                            )
                            ->searchable()
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('client_id', null)),

                        Select::make('client_id')
                            ->label('Cliente')
                            ->placeholder('Seleccione cliente')
                            ->options(fn (Get $get) => LoadCoordination::query()
                                ->where('load_id', $load->id)
                                ->where('farm_id', $get('farm_id'))
                                ->with('client')
                                ->get()
                                ->filter(fn ($coordination) => $coordination->client)
                                ->unique('client_id')
                                ->mapWithKeys(fn ($coordination) => [
                                    $coordination->client_id => $coordination->client->name,
                                ])
                                ->toArray())
                            ->searchable()
                            ->required()
                            ->disabled(fn (Get $get) => blank($get('farm_id')))
                            ->live(),
                    ])
                    ->columns(1),

                Section::make('Cajas')
                    ->schema([
                        ...$boxFields,

                        TextInput::make('total')
                            ->label('Total')
                            ->default(0)
                            ->disabled()
                            ->dehydrated(false),
                    ])
                    ->columns(2),

                Section::make()
                    ->schema([
                        Checkbox::make('piso')
                            ->label('Piso'),
                    ]),
            ])
            ->action(function (array $data, array $arguments) use ($page): void {

                DB::transaction(function () use ($data, $arguments, $page): void {

                    $pallet = Pallet::query()
                        ->where('load_id', $page->record->id)
                        ->lockForUpdate()
                        ->findOrFail($arguments['palletId']);
                    
                    // Obtener todas las coordinaciones de la finca y cliente.
                    $coordinations = LoadCoordination::query()
                        ->where('load_id', $page->record->id)
                        ->where('farm_id', $data['farm_id'])
                        ->where('client_id', $data['client_id'])
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();

                    if ($coordinations->isEmpty()) {
                        Notification::make()
                            ->danger()
                            ->title('Coordinación no encontrada')
                            ->send();

                        return;
                    }

                    // Utilizamos la primera coordinación como referencia técnica.
                    // El cálculo de disponibilidad considera todas las coordinaciones.
                    $coordination = $coordinations->first();

                    $coordinationIds = $coordinations->pluck('id');

                    // Evitar que la misma finca y cliente se agreguen dos veces
                    // a una misma paleta.
                    $alreadyInPallet = PalletDetail::query()
                        ->where('pallet_id', $pallet->id)
                        ->whereIn('load_coordination_id', $coordinationIds)
                        ->exists();

                    if ($alreadyInPallet) {
                        Notification::make()
                            ->danger()
                            ->title('Finca ya agregada')
                            ->body('Esta finca y cliente ya están registrados en esta paleta.')
                            ->send();

                        return;
                    }

                    // Consultar las cantidades ya embarcadas en TODAS las paletas
                    // para todas las coordinaciones de esta finca y cliente.
                    $allocated = PalletDetail::query()
                        ->whereIn('load_coordination_id', $coordinationIds)
                        ->selectRaw('
                            COALESCE(SUM(fb), 0) as fb,
                            COALESCE(SUM(hb), 0) as hb,
                            COALESCE(SUM(qb), 0) as qb,
                            COALESCE(SUM(eb), 0) as eb,
                            COALESCE(SUM(db), 0) as db
                        ')
                        ->first();

                    // Validar y preparar las cantidades.
                    $boxes = [];
                    $hasRequestedBoxes = false;

                    foreach (['fb', 'hb', 'qb', 'eb', 'db'] as $box) {

                        if (! $page->record->{$box . '_status'}) {
                            continue;
                        }

                        // Sumar lo recibido de todas las coordinaciones.
                        $received = $coordinations->sum(
                            fn ($item) => (int) $item->{$box . '_r'}
                        );

                        // Sumar lo que ya está registrado en las paletas.
                        $alreadyAllocated = (int) $allocated->{$box};

                        $requested = (int) ($data[$box] ?? 0);

                        $available = max(0, $received - $alreadyAllocated);

                        if ($requested > 0) {
                            $hasRequestedBoxes = true;
                        }

                        if ($requested > $available) {
                            Notification::make()
                                ->danger()
                                ->title('Cantidad de cajas excedida')
                                ->body(
                                    "Solo tienes {$available} cajas {$box} disponibles. Has ingresado {$requested}."
                                )
                                ->persistent()
                                ->send();

                            return;
                        }

                        $boxes[$box] = $requested;
                    }

                    if (! $hasRequestedBoxes) {
                        Notification::make()
                            ->warning()
                            ->title('Ingresa al menos una caja')
                            ->send();

                        return;
                    }

                    // Crear UN SOLO registro por finca y cliente en esta paleta.
                    PalletDetail::create([
                        'pallet_id' => $pallet->id,
                        'load_coordination_id' => $coordination->id,
                        'farm_id' => $coordination->farm_id,
                        'client_id' => $coordination->client_id,

                        'fb' => $boxes['fb'] ?? 0,
                        'hb' => $boxes['hb'] ?? 0,
                        'qb' => $boxes['qb'] ?? 0,
                        'eb' => $boxes['eb'] ?? 0,
                        'db' => $boxes['db'] ?? 0,

                        'piso' => (bool) ($data['piso'] ?? false),
                    ]);



                    // $coordination = LoadCoordination::query()
                    //     ->where('load_id', $page->record->id)
                    //     ->where('farm_id', $data['farm_id'])
                    //     ->where('client_id', $data['client_id'])
                    //     ->lockForUpdate()
                    //     ->firstOrFail();
                    // $activeBoxes = collect(['fb', 'hb', 'qb', 'eb', 'db'])
                    //     ->filter(fn ($box) => $page->record->{$box . '_status'});

                    // $totalReceived = $activeBoxes->sum(
                    //     fn ($box) => (int) $coordination->{$box . '_r'}
                    // );

                    // if ($totalReceived <= 0) {
                    //     Notification::make()
                    //         ->danger()
                    //         ->title('No se puede agregar la coordinación')
                    //         ->body('Esta finca y cliente no tienen cajas recibidas en esta carga.')
                    //         ->persistent()
                    //         ->send();

                    //     return;
                    // }

                    // if (PalletDetail::query()
                    //     ->where('pallet_id', $pallet->id)
                    //     ->where('load_coordination_id', $coordination->id)
                    //     ->exists()) {

                    //     Notification::make()
                    //         ->danger()
                    //         ->title('Coordinación duplicada')
                    //         ->body('Esta finca y cliente ya están agregados a esta paleta.')
                    //         ->persistent()
                    //         ->send();

                    //     return;
                    // }

                    // $allocated = PalletDetail::query()
                    //     ->where('load_coordination_id', $coordination->id)
                    //     ->selectRaw('
                    //         COALESCE(SUM(fb), 0) as fb,
                    //         COALESCE(SUM(hb), 0) as hb,
                    //         COALESCE(SUM(qb), 0) as qb,
                    //         COALESCE(SUM(eb), 0) as eb,
                    //         COALESCE(SUM(db), 0) as db
                    //     ')
                    //     ->first();

                    // $boxes = [];

                    // foreach (['fb', 'hb', 'qb', 'eb', 'db'] as $box) {
                    //     if (! $page->record->{$box . '_status'}) {
                    //         continue;
                    //     }

                    //     $received = (int) $coordination->{$box . '_r'};
                    //     $alreadyAllocated = (int) $allocated->{$box};
                    //     $requested = (int) ($data[$box] ?? 0);

                    //     $available = max(0, $received - $alreadyAllocated);

                    //     if ($requested > $available) {
                    //         Notification::make()
                    //             ->danger()
                    //             ->title('Cantidad de cajas excedida')
                    //             ->body("Solo tienes {$available} cajas {$box} disponibles. Has ingresado {$requested}.")
                    //             ->persistent()
                    //             ->send();

                    //         return;
                    //     }

                    //     $boxes[$box] = $requested;
                    // }

                    // PalletDetail::create([
                    //     'pallet_id' => $pallet->id,
                    //     'load_coordination_id' => $coordination->id,
                    //     'farm_id' => $coordination->farm_id,
                    //     'client_id' => $coordination->client_id,
                    //     ...$boxes,
                    //     'piso' => (bool) ($data['piso'] ?? false),
                    // ]);
                });
            });
    }
}
