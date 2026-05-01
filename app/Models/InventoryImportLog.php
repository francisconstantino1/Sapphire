<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryImportLog extends Model
{
    protected $table = 'inventory_import_logs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'inventory_id',
        'inventory_table',
        'old_stock_on_hand',
        'new_stock_on_hand',
        'old_available_stock',
        'new_available_stock',
        'old_expired_qty',
        'new_expired_qty',
        'remarks',
        'performed_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_stock_on_hand' => 'integer',
            'new_stock_on_hand' => 'integer',
            'old_available_stock' => 'integer',
            'new_available_stock' => 'integer',
            'old_expired_qty' => 'integer',
            'new_expired_qty' => 'integer',
        ];
    }
}
