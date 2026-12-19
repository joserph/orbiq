<?php

namespace App\Filament\Widgets;

use App\Models\Flight;
use App\Models\Load;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Livewire\Attributes\On;

class MonthlyActivityChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Actividad mensual';

    protected ?string $description = 'Evolución mensual de vuelos y cargas marítimas.';

    protected int | string | array $columnSpan = 'full';

    protected ?string $maxHeight = '200px';

    public string $period = 'this_month';

    #[On('dashboard-period-changed')]
    public function updatePeriod(string $period): void
    {
        $this->period = $period;

        $this->updateChartData();
    }

    protected function getData(): array
    {
        $today = now();

        if ($this->period === 'this_month') {
            $startDate = $today->copy()->startOfMonth();
            $endDate = $today->copy()->endOfMonth();

            $flights = Flight::query()
                ->selectRaw("DATE_FORMAT(`date`, '%Y-%m-%d') as period, COUNT(*) as total")
                ->whereBetween('date', [$startDate, $endDate])
                ->groupByRaw("DATE_FORMAT(`date`, '%Y-%m-%d')")
                ->pluck('total', 'period');

            $loads = Load::query()
                ->selectRaw("DATE_FORMAT(`date`, '%Y-%m-%d') as period, COUNT(*) as total")
                ->whereBetween('date', [$startDate, $endDate])
                ->groupByRaw("DATE_FORMAT(`date`, '%Y-%m-%d')")
                ->pluck('total', 'period');

            $dates = [];
            $labels = [];

            for ($date = $startDate->copy(); $date->lte($today); $date->addDay()) {
                $key = $date->format('Y-m-d');

                $dates[] = $key;
                $labels[] = $date->format('d');
            }

            $keys = $dates;
        } else {
            [$startDate, $endDate] = match ($this->period) {
                'last_3_months' => [
                    $today->copy()->subMonths(2)->startOfMonth(),
                    $today->copy()->endOfMonth(),
                ],
                'last_6_months' => [
                    $today->copy()->subMonths(5)->startOfMonth(),
                    $today->copy()->endOfMonth(),
                ],
                'this_year' => [
                    $today->copy()->startOfYear(),
                    $today->copy()->endOfYear(),
                ],
                default => [
                    $today->copy()->startOfMonth(),
                    $today->copy()->endOfMonth(),
                ],
            };

            $flights = Flight::query()
                ->selectRaw("DATE_FORMAT(`date`, '%Y-%m') as period, COUNT(*) as total")
                ->whereBetween('date', [$startDate, $endDate])
                ->groupByRaw("DATE_FORMAT(`date`, '%Y-%m')")
                ->pluck('total', 'period');

            $loads = Load::query()
                ->selectRaw("DATE_FORMAT(`date`, '%Y-%m') as period, COUNT(*) as total")
                ->whereBetween('date', [$startDate, $endDate])
                ->groupByRaw("DATE_FORMAT(`date`, '%Y-%m')")
                ->pluck('total', 'period');

            $keys = [];
            $labels = [];

            $monthNames = [
                1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo',
                4 => 'Abril', 5 => 'Mayo', 6 => 'Junio',
                7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre',
                10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
            ];

            for (
                $date = $startDate->copy()->startOfMonth();
                $date->lte($endDate);
                $date->addMonth()
            ) {
                $key = $date->format('Y-m');

                $keys[] = $key;
                $labels[] = $monthNames[(int) $date->format('n')];
            }
        }

        return [
            'datasets' => [
                [
                    'label' => 'Vuelos',
                    'data' => array_map(
                        fn ($key) => (int) ($flights[$key] ?? 0),
                        $keys
                    ),
                    'borderColor' => '#3B82F6',
                    'backgroundColor' => '#3B82F6',
                    'tension' => 0.3,
                ],
                [
                    'label' => 'Cargas marítimas',
                    'data' => array_map(
                        fn ($key) => (int) ($loads[$key] ?? 0),
                        $keys
                    ),
                    'borderColor' => '#10B981',
                    'backgroundColor' => '#10B981',
                    'tension' => 0.3,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
