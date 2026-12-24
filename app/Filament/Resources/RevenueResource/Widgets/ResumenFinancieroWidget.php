<?php

namespace App\Filament\Resources\RevenueResource\Widgets;

use App\Models\Bill;
use App\Models\Revenue;
use App\Services\MonthlySummary;
use Filament\Widgets\Widget;

class ResumenFinancieroWidget extends Widget
{
    protected static string $view = 'filament.resources.revenue-resource.widgets.resumen-financiero-widget';

    public Revenue $record;

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $summary = new MonthlySummary($this->record);

        return [
            'month' => ucfirst($this->record->date->translatedFormat('F \d\e Y')),
            'balances' => collect([
                Bill::TYPE_GASTO => 'del ingreso',
                Bill::TYPE_EXTRA => 'del ingreso extra',
                Bill::TYPE_AHORRO => 'del ahorro',
            ])->map(fn (string $label, string $type): array => [
                'label' => $label,
                'remaining' => $summary->remaining($type),
                'spent' => $summary->spent($type),
                'income' => $summary->income($type),
            ]),
            'categories' => $summary->categories(Bill::TYPE_GASTO),
            'extras' => $summary->categories(Bill::TYPE_EXTRA),
        ];
    }
}
