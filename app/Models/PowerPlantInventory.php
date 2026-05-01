<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PowerPlantInventory extends Model
{
    protected $table = 'power_plant_inventory';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['id', 'item_name', 'image_path', 'quantity', 'min_stock', 'max_stock', 'status', 'notes', 'brand', 'date_arrived', 'expiration_date', 'location', 'is_active'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'min_stock' => 'integer', 'max_stock' => 'integer', 'date_arrived' => 'date', 'expiration_date' => 'date', 'is_active' => 'boolean'];
    }
}
