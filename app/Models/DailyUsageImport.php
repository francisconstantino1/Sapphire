<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyUsageImport extends Model
{
    protected $table = 'daily_usage_imports';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'file_hash',
        'original_filename',
        'stored_path',
        'imported_by',
        'total_rows',
        'parsed_rows',
        'skipped_rows',
        'inserted_rows',
        'unmatched_rows',
        'deducted_items',
        'deducted_total_qty',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_rows' => 'integer',
            'parsed_rows' => 'integer',
            'skipped_rows' => 'integer',
            'inserted_rows' => 'integer',
            'unmatched_rows' => 'integer',
            'deducted_items' => 'integer',
            'deducted_total_qty' => 'decimal:2',
        ];
    }
}
