<?php

namespace App\Filament\Tables;

use Filament\Tables\Columns\TextColumn;

class TableDefaults
{
    public static function timestamps(): array
    {
        return [
            TextColumn::make('created_at')
                ->label('Creado en')
                ->since()
                ->dateTimeTooltip()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('updated_at')
                ->label('Actualizado en')
                ->since()
                ->dateTimeTooltip()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];
    }
}
