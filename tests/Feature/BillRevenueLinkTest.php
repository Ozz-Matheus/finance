<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\Revenue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BillRevenueLinkTest extends TestCase
{
    use RefreshDatabase;

    private Revenue $november;

    private Revenue $december;

    private Bill $bill;

    protected function setUp(): void
    {
        parent::setUp();

        $this->november = Revenue::create(['date' => '2026-11-01', 'amount' => 40000]);
        $this->december = Revenue::create(['date' => '2026-12-01', 'amount' => 40000]);
        $this->bill = Bill::create([
            'name' => 'Supermercado',
            'cost' => 500,
            'date' => '2026-12-09',
            'type' => Bill::TYPE_EXTRA,
            'category_id' => Category::create(['name' => 'Bebidas', 'amount' => 500])->id,
            'payment_method_id' => PaymentMethod::create(['name' => 'Efectivo'])->id,
        ]);
    }

    public function test_changing_the_date_moves_the_bill_to_that_months_revenue(): void
    {
        $this->assertSame($this->december->id, $this->bill->revenue_id);

        $this->bill->update(['date' => '2026-11-18']);

        $this->assertSame($this->november->id, $this->bill->fresh()->revenue_id);
    }

    public function test_saving_again_repairs_a_bill_linked_to_the_wrong_month(): void
    {
        DB::table('bills')->where('id', $this->bill->id)->update(['date' => '2026-11-18']);

        $this->bill->fresh()->save();

        $this->assertSame($this->november->id, $this->bill->fresh()->revenue_id);
    }

    public function test_bill_keeps_its_revenue_when_the_month_has_none(): void
    {
        $this->bill->update(['date' => '2027-01-05']);

        $this->assertSame($this->december->id, $this->bill->fresh()->revenue_id);
    }
}
