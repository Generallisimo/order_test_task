<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderDelivery extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'delivery_type',
        'pickup_point_id',
        'city',
        'street',
        'house',
        'apartment',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
