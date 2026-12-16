<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\Revenue;
use App\Services\FinanceCsvExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceCsvExportTest extends TestCase
{
    use RefreshDatabase;

    private Revenue $september;

    private Revenue $october;

    protected function setUp(): void
    {
        parent::setUp();

        $this->september = Revenue::create(['date' => '2026-09-01', 'amount' => 20000, 'extra' => 1500, 'saving' => 3000]);
        $this->october = Revenue::create(['date' => '2026-10-01', 'amount' => 21000, 'extra' => 0, 'saving' => 3000]);
        $renta = Category::create(['name' => 'Renta', 'amount' => 8000]);
        $mercado = Category::create(['name' => 'Mercado', 'amount' => 4000]);
        $debito = PaymentMethod::create(['name' => 'Débito Nu']);

        $bill = fn (array $data) => Bill::create($data + ['payment_method_id' => $debito->id]);
        $bill(['name' => 'Casa', 'cost' => 8000, 'date' => '2026-09-01', 'type' => Bill::TYPE_GASTO, 'category_id' => $renta->id]);
        $bill(['name' => 'Súper, frutas', 'cost' => 249.90, 'date' => '2026-09-12', 'type' => Bill::TYPE_GASTO, 'category_id' => $mercado->id]);
        $bill(['name' => '=Cine', 'cost' => 300, 'date' => '2026-09-20', 'type' => Bill::TYPE_EXTRA, 'category_id' => $mercado->id]);
        $bill(['name' => 'Laptop', 'cost' => 1000, 'date' => '2026-09-25', 'type' => Bill::TYPE_AHORRO, 'category_id' => $mercado->id]);
        $bill(['name' => 'Casa', 'cost' => 8000, 'date' => '2026-10-01', 'type' => Bill::TYPE_GASTO, 'category_id' => $renta->id]);
    }

    private function rows(callable $write): array
    {
        $stream = fopen('php://memory', 'w+');
        $write($stream);
        rewind($stream);
        $csv = stream_get_contents($stream);

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);

        return array_map(
            fn ($line) => str_getcsv($line, ',', '"', ''),
            array_values(array_filter(explode("\n", substr($csv, 3))))
        );
    }

    public function test_bills_export_uses_readable_names_instead_of_ids(): void
    {
        $rows = $this->rows(fn ($out) => app(FinanceCsvExporter::class)
            ->writeBills($out, Bill::query()->where('revenue_id', $this->september->id)));

        $this->assertSame(FinanceCsvExporter::BILL_HEADERS, $rows[0]);
        $this->assertCount(5, $rows); // encabezado + 4 gastos de septiembre
        $this->assertSame(['2026-09-01', 'Casa', '8000.00', 'Gasto', 'Renta', 'Débito Nu'], $rows[1]);
        $this->assertSame(['2026-09-12', 'Súper, frutas', '249.90', 'Gasto', 'Mercado', 'Débito Nu'], $rows[2]);
        $this->assertSame('Gasto Extra', $rows[3][3]);
        $this->assertSame('Gasto del Ahorro', $rows[4][3]);
    }

    public function test_bills_export_neutralizes_spreadsheet_formulas(): void
    {
        $rows = $this->rows(fn ($out) => app(FinanceCsvExporter::class)
            ->writeBills($out, Bill::query()->where('type', Bill::TYPE_EXTRA)));

        $this->assertSame("'=Cine", $rows[1][1]);
    }

    public function test_revenues_export_includes_monthly_totals_by_type(): void
    {
        $rows = $this->rows(fn ($out) => app(FinanceCsvExporter::class)
            ->writeRevenues($out, Revenue::query()));

        $this->assertSame(FinanceCsvExporter::REVENUE_HEADERS, $rows[0]);
        $this->assertSame(['2026-09', '20000.00', '1500.00', '3000.00', '8249.90', '300.00', '1000.00'], $rows[1]);
        $this->assertSame(['2026-10', '21000.00', '0.00', '3000.00', '8000.00', '0.00', '0.00'], $rows[2]);
    }

    public function test_revenues_export_can_be_limited_to_one_month(): void
    {
        $rows = $this->rows(fn ($out) => app(FinanceCsvExporter::class)
            ->writeRevenues($out, FinanceCsvExporter::forPeriod(Revenue::query(), '2026-10')));

        $this->assertCount(2, $rows); // encabezado + octubre
        $this->assertSame('2026-10', $rows[1][0]);
    }

    public function test_period_options_list_revenue_months_newest_first(): void
    {
        $this->assertSame(['2026-10', '2026-09'], array_keys(FinanceCsvExporter::periodOptions()));
    }

    public function test_cost_keeps_cents(): void
    {
        $this->assertSame('249.90', Bill::query()->where('name', 'Súper, frutas')->value('cost'));
    }
}
