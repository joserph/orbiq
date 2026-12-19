<?php

namespace App\Filament\Widgets;

use App\Models\Load;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class RecentLoads extends TableWidget
{
    protected static ?int $sort = 6;
    protected static ?string $heading = 'Últimas cargas marítimas';

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                fn (): Builder => Load::query()
            )
            ->columns([
                TextColumn::make('container_number')
                    ->label('Contenedor')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('bl')
                    ->label('BL')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('booking')
                    ->label('Booking')
                    ->searchable(),

                TextColumn::make('date')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'pending' => 'Pendiente',
                        'in_transit' => 'En tránsito',
                        'arrived' => 'Arribado',
                        'completed' => 'Completado',
                        'cancelled' => 'Cancelado',
                        default => $state ?? 'Sin estado',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'pending' => 'warning',
                        'in_transit' => 'info',
                        'arrived' => 'success',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('date', 'desc')
            ->recordUrl(
                fn (Load $record): string => route(
                    'filament.admin.resources.loads.edit',
                    ['record' => $record]
                )
            )
            ->paginated([5, 10]);
    }
}
