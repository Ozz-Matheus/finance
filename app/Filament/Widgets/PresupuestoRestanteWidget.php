<?php

namespace App\Filament\Widgets;

use App\Models\Bill;
use App\Services\MonthlySummary;
use Filament\Widgets\Widget;

class PresupuestoRestanteWidget extends Widget
{
    protected static string $view = 'filament.widgets.presupuesto-restante-widget';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        return [
            'categories' => MonthlySummary::current()?->categories(Bill::TYPE_GASTO) ?? collect(),
        ];
    }
}
