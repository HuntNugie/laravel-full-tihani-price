<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calculations', function (Blueprint $table) {
            $table->decimal('simulated_selling_price', 15, 2)
                ->nullable()
                ->after('tax_estimation_amount');
        });

        Schema::table('calculation_taxes', function (Blueprint $table) {
            $table->string('scenario', 80)
                ->nullable()
                ->after('tax_type');
            $table->unsignedTinyInteger('dpp_factor_numerator')
                ->nullable()
                ->after('tax_base_amount');
            $table->unsignedTinyInteger('dpp_factor_denominator')
                ->nullable()
                ->after('dpp_factor_numerator');
            $table->decimal('simulated_total_amount', 15, 2)
                ->nullable()
                ->after('tax_amount');
            $table->string('regulation_reference', 180)
                ->nullable()
                ->after('parameter_notes');
        });
    }

    public function down(): void
    {
        Schema::table('calculation_taxes', function (Blueprint $table) {
            $table->dropColumn([
                'scenario',
                'dpp_factor_numerator',
                'dpp_factor_denominator',
                'simulated_total_amount',
                'regulation_reference',
            ]);
        });

        Schema::table('calculations', function (Blueprint $table) {
            $table->dropColumn('simulated_selling_price');
        });
    }
};
