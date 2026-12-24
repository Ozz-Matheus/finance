<?php

namespace Tests\Feature;

use App\Filament\Resources\RevenueResource\Widgets\ResumenFinancieroWidget;
use App\Filament\Widgets\IngresosVsGastosWidget;
use App\Filament\Widgets\PresupuestoRestanteWidget;
use App\Models\Bill;
use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\Revenue;
use App\Services\MonthlySummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MonthlySummaryTest extends TestCase
{
    use RefreshDatabase;

    private Revenue $revenue;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-15 12:00:00');

        $categories = collect(['Mercado' => 10000, 'Hogar' => 500, 'Otros' => 0, 'Salud' => 750])
            ->map(fn (int $amount, string $name) => Category::create(compact('name', 'amount')));
        $method = PaymentMethod::create(['name' => 'Efectivo']);
        $this->revenue = Revenue::create(['date' => '2026-11-01', 'amount' => 20000, 'extra' => 1000, 'saving' => 5000]);

        foreach ([
            ['Mercado', 12500, Bill::TYPE_GASTO],
            ['Otros', 300, Bill::TYPE_GASTO],
            ['Hogar', 100, Bill::TYPE_GASTO],
            ['Hogar', 1700, Bill::TYPE_EXTRA],
        ] as [$category, $cost, $type]) {
            Bill::create([
                'name' => $category,
                'cost' => $cost,
                'date' => '2026-11-10',
                'type' => $type,
                'category_id' => $categories[$category]->id,
                'payment_method_id' => $method->id,
            ]);
        }
    }

    public function test_each_type_is_compared_with_its_own_income(): void
    {
        $summary = new MonthlySummary($this->revenue);

        $this->assertSame(7100.0, $summary->remaining(Bill::TYPE_GASTO));
        $this->assertSame(-700.0, $summary->remaining(Bill::TYPE_EXTRA));
        $this->assertSame(5000.0, $summary->remaining(Bill::TYPE_AHORRO));
    }

    public function test_only_categories_with_expenses_are_listed_and_extras_do_not_use_the_budget(): void
    {
        $this->assertSame([
            ['name' => 'Mercado', 'spent' => 12500.0, 'budget' => 10000.0],
            ['name' => 'Otros', 'spent' => 300.0, 'budget' => 0.0],
            ['name' => 'Hogar', 'spent' => 100.0, 'budget' => 500.0],
        ], (new MonthlySummary($this->revenue))->categories(Bill::TYPE_GASTO)->all());

        $this->assertSame([
            ['name' => 'Hogar', 'spent' => 1700.0, 'budget' => 0.0],
        ], (new MonthlySummary($this->revenue))->categories(Bill::TYPE_EXTRA)->all());
    }

    public function test_the_month_budget_wins_over_the_category_amount(): void
    {
        Category::firstWhere('name', 'Mercado')->budgets()->first()->update(['amount' => 13000]);

        $this->assertSame(13000.0, (new MonthlySummary($this->revenue))->categories(Bill::TYPE_GASTO)[0]['budget']);
    }

    public function test_dashboard_and_month_view_show_the_same_figures(): void
    {
        Livewire::test(IngresosVsGastosWidget::class)
            ->assertSee(['Te quedan del ingreso', '$7,100.00', 'Te pasaste del ingreso extra', '$700.00']);
        Livewire::test(PresupuestoRestanteWidget::class)
            ->assertSee(['Mercado', '$2,500.00 de más', 'Quedan $400.00', 'Otros'])
            ->assertDontSee('Salud');
        Livewire::test(ResumenFinancieroWidget::class, ['record' => $this->revenue])
            ->assertSee(['Te quedan del ingreso', '$7,100.00', '$2,500.00 de más', 'Gastos extra por categoría', '$1,700.00'])
            ->assertDontSee('Salud');
    }

    public function test_dashboard_works_without_revenue_for_the_month(): void
    {
        $this->travelTo('2027-01-10 12:00:00');

        Livewire::test(IngresosVsGastosWidget::class)->assertSee('Sin ingreso');
        Livewire::test(PresupuestoRestanteWidget::class)->assertSee('Todavía no hay gastos este mes.');
    }
}
