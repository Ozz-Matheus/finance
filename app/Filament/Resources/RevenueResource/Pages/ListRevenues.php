<?php

namespace App\Filament\Resources\RevenueResource\Pages;

use App\Filament\Resources\RevenueResource;
use App\Models\Revenue;
use App\Services\FinanceCsvExporter;
use Filament\Actions;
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
                ->action(function () {
                    Gate::authorize('viewAny', Revenue::class);

                    return app(FinanceCsvExporter::class)->download(
                        'finance-ingresos-'.now()->format('Ymd').'.csv',
                        fn ($output) => app(FinanceCsvExporter::class)->writeRevenues($output, Revenue::query()),
                    );
                }),
        ];
    }
}
