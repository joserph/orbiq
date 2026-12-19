<?php

namespace App\Filament\Widgets;

use App\Models\Flight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class RecentOperations extends TableWidget
{
    protected static ?int $sort = 7;
    protected static ?string $heading = 'Últimos vuelos registrados';

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                fn (): Builder => Flight::query()
            )
            ->columns([
                TextColumn::make('awb')
                    ->label('AWB')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('airline.name')
                    ->label('Aerolínea')
                    ->searchable(),

                TextColumn::make('date')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),

                IconColumn::make('status')
                    ->label('Estado')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('gray'),
            ])
            ->defaultSort('date', 'desc')
            ->recordUrl(
                fn (Flight $record): string => route(
                    'filament.admin.resources.flights.edit',
                    ['record' => $record]
                )
            )
            ->paginated([5, 10]);
    }
}
