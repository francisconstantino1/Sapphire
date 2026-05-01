<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_usages', function (Blueprint $table): void {
            $table->id();
            $table->string('inventory_id', 100);
            $table->string('item_id', 100)->nullable();
            $table->text('description')->nullable();
            $table->string('warehouse')->nullable();
            $table->string('location')->nullable();
            $table->string('uom')->nullable();
            $table->decimal('quantity', 12, 2)->default(0);
            $table->dateTime('used_at')->nullable();
            $table->date('usage_date')->nullable();
            $table->string('source_file')->nullable();
            $table->boolean('is_matched')->default(false);
            $table->timestamps();

            $table->index(['inventory_id', 'usage_date']);
            $table->index('is_matched');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_usages');
    }
};
