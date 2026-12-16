<?php

namespace App\Filament\Resources\RevenueResource\Pages;

use App\Filament\Resources\RevenueResource;
use App\Models\Revenue;
use App\Services\FinanceCsvExporter;
use Filament\Actions;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Gate;

class ListRevenues extends ListRecords
{
    protected static string $resource = RevenueResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),

            Actions\Action::make('exportCsv')
                ->label('Exportar CSV')
                ->icon('heroicon-o-document-arrow-down')
                ->visible(fn (): bool => auth()->user()?->can('viewAny', Revenue::class) ?? false)
                ->form([
                    Select::make('period')
                        ->label('Mes y año')
                        ->placeholder('Todos los meses')
                        ->options(fn (): array => FinanceCsvExporter::periodOptions())
                        ->searchable(),
                ])
                ->action(function (array $data) {
                    Gate::authorize('viewAny', Revenue::class);

                    $period = $data['period'] ?? null;
                    $query = FinanceCsvExporter::forPeriod(Revenue::query(), $period);
                    $filename = 'finance-ingresos-'.($period ?: now()->format('Ymd-His')).'.csv';

                    return app(FinanceCsvExporter::class)->download(
                        $filename,
                        fn ($output) => app(FinanceCsvExporter::class)->writeRevenues($output, $query),
                    );
                }),
        ];
    }
}
