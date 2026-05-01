<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyUsage extends Model
{
    protected $table = 'daily_usages';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'daily_usage_import_id',
        'inventory_id',
        'item_id',
        'description',
        'warehouse',
        'location',
        'uom',
        'quantity',
        'used_at',
        'usage_date',
        'source_file',
        'source_file_hash',
        'source_row',
        'is_matched',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'used_at' => 'datetime',
            'usage_date' => 'date',
            'is_matched' => 'boolean',
        ];
    }
}
