<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bill extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'cost',
        'date',
        'type',
        'category_id',
        'revenue_id',
        'payment_method_id',
    ];

    protected $casts = [
        'date' => 'date',
        'cost' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saving(function (Bill $bill) {
            // El gasto pertenece siempre al ingreso del mes de su fecha, también al editarla.
            if ($bill->date) {
                $revenue = Revenue::whereYear('date', $bill->date->year)
                    ->whereMonth('date', $bill->date->month)
                    ->first();

                if ($revenue) {
                    $bill->revenue()->associate($revenue);
                }
            }
        });
    }

    public function revenue()
    {
        return $this->belongsTo(Revenue::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    const TYPE_GASTO = 'Gasto';

    const TYPE_AHORRO = 'Ahorro';

    const TYPE_EXTRA = 'Extra';
}
