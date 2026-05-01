<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tables = [
            'mechanical_inventory',
            'office_supplies_inventory',
            'electrical_inventory',
            'chemical_inventory',
            'safety_inventory',
            'cleaning_inventory',
            'power_plant_inventory',
            'industrial_supplies_inventory',
            'production_supplies_inventory',
            'sanitation_inventory',
            'tools_inventory',
        ];

        foreach ($tables as $name) {
            if (Schema::hasTable($name) && ! Schema::hasColumn($name, 'is_active')) {
                Schema::table($name, function (Blueprint $table) {
                    $table->boolean('is_active')->default(true)->after('location');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = [
            'mechanical_inventory',
            'office_supplies_inventory',
            'electrical_inventory',
            'chemical_inventory',
            'safety_inventory',
            'cleaning_inventory',
            'power_plant_inventory',
            'industrial_supplies_inventory',
            'production_supplies_inventory',
            'sanitation_inventory',
            'tools_inventory',
        ];

        foreach ($tables as $name) {
            if (Schema::hasTable($name) && Schema::hasColumn($name, 'is_active')) {
                Schema::table($name, function (Blueprint $table) {
                    $table->dropColumn('is_active');
                });
            }
        }
    }
};
