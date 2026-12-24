<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'amount',
    ];

    public function budgets()
    {
        return $this->hasMany(Budget::class);
    }

    public function bills()
    {
        return $this->hasMany(Bill::class);
    }

    /**
     * Presupuesto del mes de esa fecha; si no hay uno, la cantidad de la categoría.
     */
    public function getBudgetAmount(CarbonInterface $date): float
    {
        $budget = $this->budgets->first(fn (Budget $budget): bool => $budget->date->isSameMonth($date));

        return (float) ($budget?->amount ?? $this->amount ?? 0);
    }
}
