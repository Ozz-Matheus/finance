<?php

namespace App\Filament\Filters;

use Filament\Forms\Components\TextInput;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Filtro por mes y año sobre una columna de fecha.
 *
 * Uso: MonthYearFilter::make('month_year') o ->column('otra_columna').
 */
class MonthYearFilter extends Filter
{
    protected string $column = 'date';

    public function column(string $column): static
    {
        $this->column = $column;

        return $this;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->form([
            TextInput::make('month_year')
                ->label('Mes y año')
                ->type('month'), // El navegador renderiza un selector nativo de mes (devuelve YYYY-MM)
        ]);

        $this->query(function (Builder $query, array $data): void {
            $date = static::parseMonth($data['month_year'] ?? null);

            if (! $date) {
                return;
            }

            // whereBetween permite a la BD usar los índices de la columna
            $query->whereBetween($this->column, [
                $date->copy()->startOfMonth(),
                $date->copy()->endOfMonth(),
            ]);
        });

        $this->indicateUsing(function (array $data): ?string {
            $date = static::parseMonth($data['month_year'] ?? null);

            return $date ? 'Mes: '.$date->translatedFormat('F Y') : null;
        });
    }

    /**
     * Acepta YYYY-MM (selector nativo) o MM/YYYY (navegadores sin soporte de type="month").
     * Devuelve null si el valor está vacío o no es válido.
     */
    protected static function parseMonth(?string $value): ?Carbon
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        // El "!" reinicia día y hora: sin él, un día 31 desborda en meses cortos.
        foreach (['!Y-m', '!m/Y'] as $format) {
            try {
                $date = Carbon::createFromFormat($format, $value);
            } catch (\Throwable) {
                continue;
            }

            if ($date && $date->format(ltrim($format, '!')) === $value) {
                return $date;
            }
        }

        return null;
    }
}
