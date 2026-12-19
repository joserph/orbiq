<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;

class DashboardPeriodFilter extends Widget
{
    protected static ?int $sort = 4;
    
    protected string $view = 'filament.widgets.dashboard-period-filter';

    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = 'full';

    public string $period = 'this_month';

    public function updatedPeriod(): void
    {
        $this->dispatch('dashboard-period-changed', period: $this->period);
    }
}