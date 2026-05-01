<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_import_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('inventory_id', 100);
            $table->string('inventory_table', 100)->nullable();
            $table->integer('old_stock_on_hand')->nullable();
            $table->integer('new_stock_on_hand')->nullable();
            $table->integer('old_available_stock')->nullable();
            $table->integer('new_available_stock')->nullable();
            $table->integer('old_expired_qty')->nullable();
            $table->integer('new_expired_qty')->nullable();
            $table->string('performed_by')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->index('inventory_id');
            $table->index('inventory_table');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_import_logs');
    }
};
