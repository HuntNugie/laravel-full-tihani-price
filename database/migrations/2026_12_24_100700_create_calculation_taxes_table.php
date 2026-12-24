<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calculation_taxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('calculation_id')->constrained('calculations')->cascadeOnDelete();
            $table->string('tax_type', 60)->default('PPN');
            $table->enum('status', [
                'not_available',
                'pending_validation',
                'available',
                'not_applicable',
            ])->default('not_available')->index();
            $table->decimal('tax_base_amount', 15, 2)->nullable();
            $table->decimal('tax_rate', 7, 4)->nullable();
            $table->decimal('tax_amount', 15, 2)->nullable();
            $table->text('parameter_notes')->nullable();
            $table->text('simulation_disclaimer')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calculation_taxes');
    }
};
