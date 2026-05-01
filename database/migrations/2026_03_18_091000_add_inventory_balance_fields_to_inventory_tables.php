<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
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

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->string('warehouse')->nullable()->after('location');
                $table->text('description')->nullable()->after('item_name');
                $table->decimal('unit_cost', 15, 4)->nullable()->after('description');
                $table->integer('stock_on_hand')->nullable()->after('quantity');
                $table->integer('expired_qty')->nullable()->after('stock_on_hand');
                $table->integer('available_stock')->nullable()->after('expired_qty');
                $table->timestamp('last_imported_at')->nullable()->after('available_stock');
            });
        }
    }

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

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn([
                    'warehouse',
                    'description',
                    'unit_cost',
                    'stock_on_hand',
                    'expired_qty',
                    'available_stock',
                    'last_imported_at',
                ]);
            });
        }
    }
};
