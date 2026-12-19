<?php

namespace App\Filament\Widgets;

use App\Models\Client;
use App\Models\Farm;
use App\Models\Flight;
use App\Models\Load;
use App\Models\Commercializer;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Attributes\On;

class OverviewStats extends StatsOverviewWidget
{
    protected static ?int $sort = 5;

    public string $period = 'this_month';

    #[On('dashboard-period-changed')]
    public function updatePeriod(string $period): void
    {
        $this->period = $period;
    }

    protected function getStats(): array
    {
        [$startDate, $endDate] = match ($this->period) {
            'last_3_months' => [
                now()->subMonths(2)->startOfMonth(),
                now()->endOfMonth(),
            ],
            'last_6_months' => [
                now()->subMonths(5)->startOfMonth(),
                now()->endOfMonth(),
            ],
            'this_year' => [
                now()->startOfYear(),
                now()->endOfYear(),
            ],
            default => [
                now()->startOfMonth(),
                now()->endOfMonth(),
            ],
        };

        $flights = Flight::whereBetween('date', [
            $startDate,
            $endDate,
        ])->count();

        $loads = Load::whereBetween('date', [
            $startDate,
            $endDate,
        ])->count();

        return [
            Stat::make('Clientes', Client::count())
                ->description('Clientes registrados')
                ->descriptionIcon('heroicon-m-users')
                ->color('info'),

            Stat::make('Fincas', Farm::count())
                ->description('Fincas registradas')
                ->descriptionIcon('heroicon-m-building-office-2')
                ->color('success'),

            Stat::make('Vuelos', $flights)
                ->description('Vuelos del período')
                ->descriptionIcon('heroicon-m-paper-airplane')
                ->color('primary'),

            Stat::make('Cargas marítimas', $loads)
                ->description('Cargas del período')
                ->descriptionIcon('heroicon-m-cube')
                ->color('warning'),

            Stat::make('Comercializadoras', Commercializer::count())
                ->description('Comercializadoras registradas')
                ->descriptionIcon('heroicon-m-building-storefront')
                ->color('info'),

            Stat::make('Usuarios', User::count())
                ->description('Usuarios registrados')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('gray'),
        ];
    }
}
