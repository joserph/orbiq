<?php

namespace App\Filament\Widgets;

use App\Models\Client;
use App\Models\Farm;
use App\Models\Flight;
use App\Models\Load;
use Filament\Widgets\Widget;

class ModuleShortcuts extends Widget
{
    protected static ?int $sort = 1;
    protected string $view = 'filament.widgets.module-shortcuts';

    protected int | string | array $columnSpan = 'full';

    protected static bool $isLazy = false;

    protected function getViewData(): array
    {
        return [
            'flightsCount' => Flight::count(),
            'loadsCount' => Load::count(),
            'clientsCount' => Client::count(),
            'farmsCount' => Farm::count(),
        ];
    }
}
