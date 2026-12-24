<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\RevenueResource;
use App\Models\Bill;
use App\Services\MonthlySummary;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class IngresosVsGastosWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $summary = MonthlySummary::current();

        if (! $summary) {
            return [
                Stat::make('Este mes', 'Sin ingreso')
                    ->description('Registra el ingreso de este mes para empezar')
                    ->color('warning')
                    ->url(RevenueResource::getUrl('index')),
            ];
        }

        $url = RevenueResource::getUrl('view', ['record' => $summary->revenue]);
        $money = fn (float $amount): string => '$'.number_format($amount, 2);

        $balance = fn (string $label, string $type): Stat => Stat::make(
            $summary->remaining($type) >= 0 ? "Te quedan {$label}" : "Te pasaste {$label}",
            $money(abs($summary->remaining($type))),
        )
            ->description("Gastado {$money($summary->spent($type))} de {$money($summary->income($type))}")
            ->color($summary->remaining($type) >= 0 ? 'success' : 'danger')
            ->url($url);

        return [
            $balance('del ingreso', Bill::TYPE_GASTO),
            $balance('del ingreso extra', Bill::TYPE_EXTRA),
        ];
    }

    protected function getColumns(): int
    {
        return 2;
    }
}
