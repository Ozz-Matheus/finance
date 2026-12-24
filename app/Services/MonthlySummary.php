<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\Revenue;
use Illuminate\Support\Collection;

/**
 * Cálculos de un mes, compartidos por el escritorio y la vista del ingreso.
 *
 * Los gastos normales se comparan con el ingreso base y con el presupuesto;
 * los extras solo con el ingreso extra, y los del ahorro solo con el ahorro.
 */
class MonthlySummary
{
    private Collection $bills;

    public function __construct(public readonly Revenue $revenue)
    {
        $this->bills = $revenue->bills()->with('category.budgets')->get();
    }

    public static function current(): ?self
    {
        $revenue = Revenue::query()
            ->whereYear('date', now()->year)
            ->whereMonth('date', now()->month)
            ->first();

        return $revenue ? new self($revenue) : null;
    }

    public function income(string $type): float
    {
        return (float) match ($type) {
            Bill::TYPE_GASTO => $this->revenue->amount,
            Bill::TYPE_EXTRA => $this->revenue->extra,
            Bill::TYPE_AHORRO => $this->revenue->saving,
        };
    }

    public function spent(string $type): float
    {
        return (float) $this->bills->where('type', $type)->sum('cost');
    }

    public function remaining(string $type): float
    {
        return $this->income($type) - $this->spent($type);
    }

    /**
     * Solo las categorías con gastos de ese tipo, de mayor a menor.
     * El presupuesto se incluye únicamente en los gastos normales.
     *
     * @return Collection<int, array{name: string, spent: float, budget: float}>
     */
    public function categories(string $type): Collection
    {
        return $this->bills
            ->where('type', $type)
            ->groupBy('category_id')
            ->map(function (Collection $bills) use ($type): array {
                $category = $bills->first()->category;

                return [
                    'name' => $category?->name ?? 'Sin categoría',
                    'spent' => (float) $bills->sum('cost'),
                    'budget' => $type === Bill::TYPE_GASTO
                        ? ($category?->getBudgetAmount($this->revenue->date) ?? 0.0)
                        : 0.0,
                ];
            })
            ->sortByDesc('spent')
            ->values();
    }
}
