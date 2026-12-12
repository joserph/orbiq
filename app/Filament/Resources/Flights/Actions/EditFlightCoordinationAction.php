<?php

namespace App\Filament\Resources\Flights\Actions;

use App\Models\Client;
use App\Models\Commercializer;
use App\Models\Farm;
use App\Models\FlightCoordination;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;

class EditFlightCoordinationAction
{
    public static function make(): Action
    {
        $updateCalculations = function (callable $get, callable $set): void {
            $fb = (int) ($get('fb') ?? 0);
            $hb = (int) ($get('hb') ?? 0);
            $qb = (int) ($get('qb') ?? 0);
            $eb = (int) ($get('eb') ?? 0);
            $db = (int) ($get('db') ?? 0);

            $fbR = (int) ($get('fb_r') ?? 0);
            $hbR = (int) ($get('hb_r') ?? 0);
            $qbR = (int) ($get('qb_r') ?? 0);
            $ebR = (int) ($get('eb_r') ?? 0);
            $dbR = (int) ($get('db_r') ?? 0);

            $fulls =
                ($fb * 1) +
                ($hb * 0.5) +
                ($qb * 0.25) +
                ($eb * 0.125) +
                ($db * 0.0625);

            $pieces =
                $fb +
                $hb +
                $qb +
                $eb +
                $db;

            $fullsR =
                ($fbR * 1) +
                ($hbR * 0.5) +
                ($qbR * 0.25) +
                ($ebR * 0.125) +
                ($dbR * 0.0625);

            $piecesR =
                $fbR +
                $hbR +
                $qbR +
                $ebR +
                $dbR;

            // $missing = $pieces - $piecesR;
            $missing = max($pieces - $piecesR, 0);

            $set('fulls', number_format($fulls, 3, '.', ''));
            $set('pieces', $pieces);
            $set('fulls_r', number_format($fullsR, 3, '.', ''));
            $set('pieces_r', $piecesR);
            $set('missing', $missing);
        };

        return Action::make('editCoordination')
            ->label('Edit')
            ->icon('heroicon-o-pencil-square')
            ->modalHeading('Edit Flight Coordination')
            ->modalWidth('7xl')
            ->schema([
                Section::make('Coordinated info')
                    ->extraAttributes(['class' => 'mi-seccion-compacta'])
                    ->columns(5)
                    ->schema([
                        Select::make('farm_id')
                            ->label('Farm')
                            ->getSearchResultsUsing(function (string $search): array {
                                return Farm::query()
                                    ->where(function ($query) use ($search) {
                                        $query->where('name', 'like', "%{$search}%")
                                            ->orWhere('trade_name', 'like', "%{$search}%");
                                    })
                                    ->orderBy('name')
                                    ->limit(50)
                                    ->get(['id', 'name', 'trade_name'])
                                    ->mapWithKeys(fn ($farm) => [
                                        $farm->id => $farm->name . ' | ' . $farm->trade_name,
                                    ])
                                    ->all();
                            })
                            ->getOptionLabelUsing(function ($value): ?string {
                                $farm = Farm::find($value);

                                return $farm
                                    ? $farm->name . ' | ' . $farm->trade_name
                                    : null;
                            })
                            ->searchable()
                            ->required()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(function ($set) {
                                $set('varieties', []);
                            })
                            ->columnSpan(2),
                        // Select::make('farm_id')
                        //     ->label('Farm')
                        //     ->options(
                        //         Farm::query()
                        //             ->orderBy('name')
                        //             ->pluck('name', 'id')
                        //     )
                        //     ->searchable()
                        //     ->preload()
                        //     ->required()
                        //     ->native(false)
                        //     ->live()
                        //     ->afterStateUpdated(function ($set) {
                        //         $set('varieties', []);
                        //     })
                        //     ->columnSpan(2),
                        TextInput::make('hawb')
                            ->label('HAWB')
                            ->required()
                            ->maxLength(255),
                        Select::make('client_id')
                            ->label('Client')
                            ->options(
                                Client::query()
                                    ->whereJsonContains('load_types', 'air')
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(function (Set $set) {
                                $set('marketer_id', null);
                            })
                            ->columnSpan(2),
                        // Select::make('client_id')
                        //     ->label('Client')
                        //     ->options(
                        //         Client::query()
                        //             ->orderBy('name')
                        //             ->pluck('name', 'id')
                        //     )
                        //     ->searchable()
                        //     ->preload()
                        //     ->required()
                        //     ->native(false)
                        //     ->columnSpan(2),
                        Select::make('marketer_id')
                            ->label('Commercializer')
                            ->options(
                                Commercializer::query()
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                            )
                            ->searchable()
                            ->preload()
                            ->native(false),
                        CheckboxList::make('varieties')
                            ->label('Flower Varieties')
                            ->required()
                            ->options(function ($get): array {

                                $farmId = $get('farm_id');

                                if (! $farmId) {
                                    return [];
                                }

                                return Farm::find($farmId)
                                    ?->flowerVarieties()
                                    ->where('flower_varieties.status', true)
                                    ->orderBy('flower_varieties.name')
                                    ->pluck(
                                        'flower_varieties.name',
                                        'flower_varieties.id'
                                    )
                                    ->toArray() ?? [];
                            })
                            ->columnSpan(2)
                            ->bulkToggleable()
                            ->disabled(fn ($get): bool => ! $get('farm_id')),
                    ]),
                // =====================================================
                // COORDINATED BOXES
                // =====================================================
                Section::make('Coordinated Boxes')
                    ->extraAttributes(['class' => 'mi-seccion-compacta'])
                    ->columns(7)
                    ->schema([
                        TextInput::make('fb')
                            ->label('FB')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->visible(
                                fn ($livewire) =>
                                    (bool) $livewire->record->fb_status
                            )
                            ->live()
                            ->afterStateUpdated($updateCalculations),
                        TextInput::make('hb')
                            ->label('HB')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->visible(
                                fn ($livewire) =>
                                    (bool) $livewire->record->hb_status
                            )
                            ->live()
                            ->afterStateUpdated($updateCalculations),
                        TextInput::make('qb')
                            ->label('QB')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->visible(
                                fn ($livewire) =>
                                    (bool) $livewire->record->qb_status
                            )
                            ->live()
                            ->afterStateUpdated($updateCalculations),
                        TextInput::make('eb')
                            ->label('EB')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->visible(
                                fn ($livewire) =>
                                    (bool) $livewire->record->eb_status
                            )
                            ->live()
                            ->afterStateUpdated($updateCalculations),
                        TextInput::make('db')
                            ->label('DB')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->visible(
                                fn ($livewire) =>
                                    (bool) $livewire->record->db_status
                            )
                            ->live()
                            ->afterStateUpdated($updateCalculations),
                        TextInput::make('fulls')
                            ->label('FULLS')
                            ->readOnly()
                            ->dehydrated(false)
                            ->default('0.000'),
                        TextInput::make('pieces')
                            ->label('PIECES')
                            ->readOnly()
                            ->dehydrated(false)
                            ->default(0),
                    ])
                    ->columnSpanFull(),

                // =====================================================
                // RECEIVED BOXES
                // =====================================================

                Section::make('Received Boxes')
                    ->extraAttributes(['class' => 'mi-seccion-compacta'])
                    ->columns(8)
                    ->secondary()
                    ->schema([

                        TextInput::make('fb_r')
                            ->label('FB')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->visible(
                                fn ($livewire) =>
                                    (bool) $livewire->record->fb_status
                            )
                            ->live()
                            ->afterStateUpdated($updateCalculations),
                        TextInput::make('hb_r')
                            ->label('HB')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->visible(
                                fn ($livewire) =>
                                    (bool) $livewire->record->hb_status
                            )
                            ->live()
                            ->afterStateUpdated($updateCalculations),
                        TextInput::make('qb_r')
                            ->label('QB')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->visible(
                                fn ($livewire) =>
                                    (bool) $livewire->record->qb_status
                            )
                            ->live()
                            ->afterStateUpdated($updateCalculations),
                        TextInput::make('eb_r')
                            ->label('EB')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->visible(
                                fn ($livewire) =>
                                    (bool) $livewire->record->eb_status
                            )
                            ->live()
                            ->afterStateUpdated($updateCalculations),
                        TextInput::make('db_r')
                            ->label('DB')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->visible(
                                fn ($livewire) =>
                                    (bool) $livewire->record->db_status
                            )
                            ->live()
                            ->afterStateUpdated($updateCalculations),
                        TextInput::make('fulls_r')
                            ->label('FULLS')
                            ->readOnly()
                            ->dehydrated(false)
                            ->default('0.000'),
                        TextInput::make('pieces_r')
                            ->label('PIECES')
                            ->readOnly()
                            ->dehydrated(false)
                            ->default(0),
                        TextInput::make('returns')
                            ->label('Returns')
                            ->numeric()
                            ->default(0)
                            ->minValue(0),
                    ])
                    ->columnSpanFull(),

                // =====================================================
                // OBSERVATION
                // =====================================================

                Textarea::make('observation')
                    ->label('Observation')
                    ->rows(1)
                    ->columnSpanFull(),
            ])

            // =========================================================
            // LOAD EXISTING DATA
            // =========================================================

            ->fillForm(function (array $arguments): array {

                $coordination = FlightCoordination::findOrFail(
                    $arguments['coordination']
                );

                return [

                    'hawb' => $coordination->hawb,

                    'client_id' => $coordination->client_id,

                    'farm_id' => $coordination->farm_id,

                    'marketer_id' => $coordination->marketer_id,

                    'varieties' => $coordination->varieties ?? [],

                    'fb' => $coordination->fb,
                    'hb' => $coordination->hb,
                    'qb' => $coordination->qb,
                    'eb' => $coordination->eb,
                    'db' => $coordination->db,
                    'fulls' => $coordination->fulls,
                    'pieces' => $coordination->pieces,

                    'fb_r' => $coordination->fb_r,
                    'hb_r' => $coordination->hb_r,
                    'qb_r' => $coordination->qb_r,
                    'eb_r' => $coordination->eb_r,
                    'db_r' => $coordination->db_r,
                    'fulls_r' => $coordination->fulls_r,
                    'pieces_r' => $coordination->pieces_r,

                    'returns' => $coordination->returns,

                    'observation' => $coordination->observation,
                ];
            })

            // =========================================================
            // SAVE
            // =========================================================

            ->action(function (
                array $data,
                array $arguments,
            ): void {

                $coordination = FlightCoordination::findOrFail(
                    $arguments['coordination']
                );

                $flight = $coordination->flight;

                $allowedBoxes = [

                    'fb' => (bool) $flight->fb_status,
                    'hb' => (bool) $flight->hb_status,
                    'qb' => (bool) $flight->qb_status,
                    'eb' => (bool) $flight->eb_status,
                    'db' => (bool) $flight->db_status,

                    'fb_r' => (bool) $flight->fb_status,
                    'hb_r' => (bool) $flight->hb_status,
                    'qb_r' => (bool) $flight->qb_status,
                    'eb_r' => (bool) $flight->eb_status,
                    'db_r' => (bool) $flight->db_status,
                ];

                foreach ($allowedBoxes as $field => $allowed) {

                    if (! $allowed) {
                        $data[$field] = 0;
                    }
                }

                $coordination->update($data);
            });
    }
}