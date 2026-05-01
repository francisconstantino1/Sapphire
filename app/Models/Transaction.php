<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    protected $table = 'transactions';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'item_id',
        'quantity',
        'type',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
