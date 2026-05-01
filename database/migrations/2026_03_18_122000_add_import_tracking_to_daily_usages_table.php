<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_usages', function (Blueprint $table): void {
            $table->unsignedBigInteger('daily_usage_import_id')->nullable()->after('id');
            $table->integer('source_row')->nullable()->after('daily_usage_import_id');
            $table->string('source_file_hash', 64)->nullable()->after('source_file');

            $table->index('daily_usage_import_id');
            $table->index('source_file_hash');
        });
    }

    public function down(): void
    {
        Schema::table('daily_usages', function (Blueprint $table): void {
            $table->dropColumn(['daily_usage_import_id', 'source_row', 'source_file_hash']);
        });
    }
};
