<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calculations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->unique()->constrained('products')->restrictOnDelete();
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_cost', 15, 2);
            $table->decimal('total_cost', 15, 2);
            $table->decimal('procurement_cost_total', 15, 2)->default(0);
            $table->decimal('operational_cost_total', 15, 2)->default(0);
            $table->decimal('total_hpp', 15, 2);
            $table->decimal('hpp_per_unit', 15, 2);
            $table->decimal('profit_margin_percent', 7, 4)->default(0);
            $table->decimal('profit_amount', 15, 2)->default(0);
            $table->decimal('base_selling_price', 15, 2);
            $table->decimal('base_selling_price_per_unit', 15, 2);
            $table->enum('tax_status', [
                'not_available',
                'pending_validation',
                'available',
                'not_applicable',
            ])->default('not_available')->index();
            $table->decimal('tax_base_amount', 15, 2)->nullable();
            $table->decimal('tax_estimation_amount', 15, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calculations');
    }
};
