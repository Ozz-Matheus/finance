<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\Revenue;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exporta gastos e ingresos a CSV legible (nombres en lugar de IDs),
 * pensado para abrirse en Excel o dárselo a un LLM para analizarlo.
 */
class FinanceCsvExporter
{
    public const BILL_HEADERS = [
        'fecha', 'concepto', 'monto', 'tipo', 'categoria', 'metodo_de_pago',
    ];

    public const REVENUE_HEADERS = [
        'mes', 'ingreso', 'extra', 'ahorro',
        'total_gastos', 'total_gastos_extra', 'total_gastos_del_ahorro',
    ];

    public const TYPE_LABELS = [
        Bill::TYPE_GASTO => 'Gasto',
        Bill::TYPE_EXTRA => 'Gasto Extra',
        Bill::TYPE_AHORRO => 'Gasto del Ahorro',
    ];

    /**
     * Meses con ingreso registrado, para el selector "Mes y año" de las exportaciones.
     *
     * @return array<string, string> ['2026-11' => 'Noviembre 2026', ...]
     */
    public static function periodOptions(): array
    {
        return Revenue::query()
            ->orderByDesc('date')
            ->get(['date'])
            ->mapWithKeys(fn (Revenue $revenue): array => [
                $revenue->date->format('Y-m') => ucfirst($revenue->date->locale('es')->translatedFormat('F Y')),
            ])
            ->all();
    }

    /**
     * Filtra la consulta al mes AAAA-MM de la columna date; sin periodo no filtra.
     */
    public static function forPeriod(Builder $query, ?string $period): Builder
    {
        if (! $period) {
            return $query;
        }

        return $query
            ->whereYear('date', substr($period, 0, 4))
            ->whereMonth('date', substr($period, 5, 2));
    }

    public function download(string $filename, callable $writer): StreamedResponse
    {
        return response()->streamDownload(function () use ($writer): void {
            $output = fopen('php://output', 'wb');

            try {
                $writer($output);
            } finally {
                fclose($output);
            }
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  resource  $output
     * @param  Builder<Bill>  $query
     */
    public function writeBills($output, Builder $query): void
    {
        $this->start($output, self::BILL_HEADERS);

        $query->with(['category:id,name', 'paymentMethod:id,name'])
            ->orderBy('date')
            ->orderBy('id')
            ->lazy(500)
            ->each(fn (Bill $bill) => $this->row($output, [
                $bill->date?->format('Y-m-d'),
                $bill->name,
                $this->money($bill->cost),
                self::TYPE_LABELS[$bill->type] ?? $bill->type,
                $bill->category?->name ?? 'Sin categoría',
                $bill->paymentMethod?->name ?? 'Sin método',
            ]));
    }

    /**
     * @param  resource  $output
     * @param  Builder<Revenue>  $query
     */
    public function writeRevenues($output, Builder $query): void
    {
        $this->start($output, self::REVENUE_HEADERS);

        $sumOf = fn (string $alias, string $type) => [
            "bills as {$alias}" => fn (Builder $q) => $q->where('type', $type),
        ];

        $query
            ->withSum($sumOf('total_gastos', Bill::TYPE_GASTO), 'cost')
            ->withSum($sumOf('total_gastos_extra', Bill::TYPE_EXTRA), 'cost')
            ->withSum($sumOf('total_gastos_ahorro', Bill::TYPE_AHORRO), 'cost')
            ->orderBy('date')
            ->lazy(500)
            ->each(fn (Revenue $revenue) => $this->row($output, [
                $revenue->date?->format('Y-m'),
                $this->money($revenue->amount),
                $this->money($revenue->extra),
                $this->money($revenue->saving),
                $this->money($revenue->total_gastos),
                $this->money($revenue->total_gastos_extra),
                $this->money($revenue->total_gastos_ahorro),
            ]));
    }

    private function start($output, array $headers): void
    {
        fwrite($output, "\xEF\xBB\xBF"); // BOM para que Excel lea bien los acentos
        fputcsv($output, $headers, ',', '"', '');
    }

    private function row($output, array $values): void
    {
        fputcsv($output, array_map(fn ($value) => $this->safeCell($value), $values), ',', '"', '');
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    /**
     * Evita que Excel interprete como fórmula un texto que empieza con = + - @.
     */
    private function safeCell(mixed $value): string
    {
        $value = (string) ($value ?? '');

        return preg_match('/^\s*[=+@]|^\s*-(?!\d)/u', $value) ? "'".$value : $value;
    }
}
