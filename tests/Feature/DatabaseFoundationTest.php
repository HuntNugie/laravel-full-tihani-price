<?php

namespace Tests\Feature;

use App\Models\Calculation;
use App\Models\CalculationDetail;
use App\Models\CalculationTax;
use App\Models\Category;
use App\Models\CostComponent;
use App\Models\Product;
use App\Models\Unit;
use Database\Seeders\SyntheticDevelopmentSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tests_run_against_isolated_mysql_test_database(): void
    {
        $this->assertSame('mysql', DB::getDefaultConnection());
        $this->assertSame('tihani_db_test', DB::connection()->getDatabaseName());
    }

    public function test_required_tables_exist_and_unapproved_operational_costs_table_does_not_exist(): void
    {
        foreach ([
            'users',
            'categories',
            'units',
            'cost_components',
            'products',
            'calculations',
            'calculation_details',
            'calculation_taxes',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table {$table} to exist.");
        }

        $this->assertFalse(Schema::hasTable('operational_costs'));
        $this->assertTrue(Schema::hasColumn('users', 'email'));
        $this->assertFalse(Schema::hasColumn('users', 'username'));
    }

    public function test_products_table_stores_only_master_identity_without_cost_or_quantity_columns(): void
    {
        foreach (['id', 'code', 'name', 'category_id', 'unit_id', 'created_at', 'updated_at'] as $column) {
            $this->assertTrue(Schema::hasColumn('products', $column));
        }

        foreach ([
            'quantity',
            'unit_cost',
            'purchase_price',
            'modal',
            'total_hpp',
            'profit_amount',
            'base_selling_price',
            'tax_estimation_amount',
        ] as $forbiddenColumn) {
            $this->assertFalse(
                Schema::hasColumn('products', $forbiddenColumn),
                "Forbidden column {$forbiddenColumn} must not exist on products table."
            );
        }
    }

    public function test_monetary_and_percentage_columns_use_decimal_not_float(): void
    {
        $database = DB::connection()->getDatabaseName();
        $columns = DB::select(
            "SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, NUMERIC_PRECISION, NUMERIC_SCALE
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = ?
               AND TABLE_NAME IN ('calculations', 'calculation_details', 'calculation_taxes')
               AND DATA_TYPE IN ('decimal', 'float', 'double')",
            [$database]
        );

        $this->assertNotEmpty($columns);

        foreach ($columns as $column) {
            $this->assertSame(
                'decimal',
                $column->DATA_TYPE,
                "{$column->TABLE_NAME}.{$column->COLUMN_NAME} must be decimal, got {$column->DATA_TYPE}."
            );
        }
    }

    public function test_master_product_can_exist_without_calculation_and_eloquent_relations_work(): void
    {
        $category = Category::factory()->create();
        $unit = Unit::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
        ]);

        $this->assertNull($product->calculation);
        $this->assertTrue($product->category->is($category));
        $this->assertTrue($product->unit->is($unit));
        $this->assertCount(1, $category->products);
        $this->assertCount(1, $unit->products);

        $component = CostComponent::factory()->procurement()->create();
        $calculation = Calculation::factory()->create(['product_id' => $product->id]);
        $detail = CalculationDetail::factory()->create([
            'calculation_id' => $calculation->id,
            'cost_component_id' => $component->id,
            'amount' => '60000.00',
        ]);
        $tax = CalculationTax::factory()->create([
            'calculation_id' => $calculation->id,
        ]);

        $product->refresh();

        $this->assertTrue($product->calculation->is($calculation));
        $this->assertTrue($calculation->product->is($product));
        $this->assertTrue($calculation->details->first()->is($detail));
        $this->assertTrue($detail->costComponent->is($component));
        $this->assertTrue($component->calculationDetails->first()->is($detail));
        $this->assertTrue($calculation->taxes->first()->is($tax));
        $this->assertSame(Calculation::TAX_STATUS_NOT_AVAILABLE, $calculation->tax_status);
        $this->assertNull($calculation->tax_estimation_amount);
        $this->assertNull($tax->tax_rate);
        $this->assertNull($tax->tax_amount);
    }

    public function test_unique_constraint_prevents_duplicate_active_calculation_for_same_product(): void
    {
        $product = Product::factory()->create();
        Calculation::factory()->create(['product_id' => $product->id]);

        $this->expectException(QueryException::class);
        Calculation::factory()->create(['product_id' => $product->id]);
    }

    public function test_product_with_active_calculation_cannot_be_deleted(): void
    {
        $product = Product::factory()->create();
        Calculation::factory()->create(['product_id' => $product->id]);

        $this->expectException(QueryException::class);
        $product->delete();
    }

    public function test_deleting_calculation_cascades_details_and_taxes_without_deleting_product(): void
    {
        $product = Product::factory()->create();
        $calculation = Calculation::factory()->create(['product_id' => $product->id]);
        $detail = CalculationDetail::factory()->create(['calculation_id' => $calculation->id]);
        $tax = CalculationTax::factory()->create(['calculation_id' => $calculation->id]);

        $calculation->delete();

        $this->assertDatabaseMissing('calculations', ['id' => $calculation->id]);
        $this->assertDatabaseMissing('calculation_details', ['id' => $detail->id]);
        $this->assertDatabaseMissing('calculation_taxes', ['id' => $tax->id]);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_referenced_category_unit_and_cost_component_cannot_be_deleted(): void
    {
        $category = Category::factory()->create();
        $unit = Unit::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
        ]);
        $component = CostComponent::factory()->procurement()->create();
        $calculation = Calculation::factory()->create(['product_id' => $product->id]);
        CalculationDetail::factory()->create([
            'calculation_id' => $calculation->id,
            'cost_component_id' => $component->id,
        ]);

        try {
            $category->delete();
            $this->fail('Expected Category delete to fail due to FK restrict.');
        } catch (QueryException) {
            $this->assertDatabaseHas('categories', ['id' => $category->id]);
        }

        try {
            $unit->delete();
            $this->fail('Expected Unit delete to fail due to FK restrict.');
        } catch (QueryException) {
            $this->assertDatabaseHas('units', ['id' => $unit->id]);
        }

        try {
            $component->delete();
            $this->fail('Expected CostComponent delete to fail due to FK restrict.');
        } catch (QueryException) {
            $this->assertDatabaseHas('cost_components', ['id' => $component->id]);
        }
    }

    public function test_synthetic_development_seeder_is_idempotent(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseHas('users', ['email' => 'admin@tihani.local']);
        $this->assertDatabaseHas('categories', ['name' => 'Perabot Kelas']);
        $this->assertDatabaseHas('units', ['name' => 'Pcs']);
        $this->assertDatabaseHas('cost_components', ['name' => 'Ongkos Kirim', 'type' => CostComponent::TYPE_PROCUREMENT]);
        $this->assertDatabaseHas('products', ['code' => 'PRD-0001']);
        $this->assertSame(1, DB::table('users')->count());
        $this->assertSame(5, DB::table('categories')->count());
        $this->assertSame(6, DB::table('units')->count());
        $this->assertSame(6, DB::table('cost_components')->count());
        $this->assertSame(12, DB::table('products')->count());
        $this->assertSame(10, DB::table('calculations')->count());
        $this->assertSame(10, DB::table('calculation_taxes')->count());
    }
}
