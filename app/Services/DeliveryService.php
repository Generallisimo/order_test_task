<?php

namespace App\Services;

use App\Models\Order;

class DeliveryService
{
    public function create(Order $order, array $deliveryData): void
    {
        $order->delivery()->create([
            'delivery_type' => $deliveryData['type'],
            'pickup_point_id' => $deliveryData['pickup_point_id'] ?? null,
            'city' => $deliveryData['city'] ?? null,
            'street' => $deliveryData['street'] ?? null,
            'house' => $deliveryData['house'] ?? null,
            'apartment' => $deliveryData['apartment'] ?? null,
        ]);
    }
}
