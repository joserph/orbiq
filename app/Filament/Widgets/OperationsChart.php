<?php

namespace App\Filament\Widgets;

use App\Models\Flight;
use App\Models\Load;
use Filament\Widgets\ChartWidget;

class OperationsChart extends ChartWidget
{
    protected static ?int $sort = 3;
    protected ?string $heading = 'Operaciones registradas';

    protected ?string $description = 'Comparación de carga aérea y marítima.';
    // protected ?string $maxWidth = 'full';
    protected int | string | array $columnSpan = 2;
    protected ?string $maxHeight = '200px';

    protected function getData(): array
    {
        return [
            'datasets' => [
                [
                    'label' => 'Vuelos',
                    'data' => [Flight::count(), 0],
                    'backgroundColor' => '#3B82F6',
                    'borderRadius' => 8,
                ],
                [
                    'label' => 'Cargas marítimas',
                    'data' => [0, Load::count()],
                    'backgroundColor' => '#10B981',
                    'borderRadius' => 8,
                ],
            ],
            'labels' => ['Vuelos', 'Cargas marítimas'],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
