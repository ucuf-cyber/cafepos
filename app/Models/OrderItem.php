<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'menu_item_id', 'menu_name', 'unit_price',
        'quantity', 'variant', 'notes', 'subtotal',
    ];

    protected $casts = [
        'variant' => 'array',
        'unit_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    /** Varian dan catatan item dalam satu baris, misal "L, Dingin, gula sedikit". */
    public function getDetailTextAttribute(): string
    {
        return collect($this->variant ?? [])->flatten()->push($this->notes)->filter()->join(', ');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function menuItem()
    {
        return $this->belongsTo(MenuItem::class);
    }
}
