<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_usage_imports', function (Blueprint $table): void {
            $table->id();
            $table->string('file_hash', 64)->unique();
            $table->string('original_filename')->nullable();
            $table->string('stored_path')->nullable();
            $table->string('imported_by')->nullable();
            $table->integer('total_rows')->default(0);
            $table->integer('parsed_rows')->default(0);
            $table->integer('skipped_rows')->default(0);
            $table->integer('inserted_rows')->default(0);
            $table->integer('unmatched_rows')->default(0);
            $table->integer('deducted_items')->default(0);
            $table->decimal('deducted_total_qty', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_usage_imports');
    }
};
