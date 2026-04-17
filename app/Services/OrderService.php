<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(
        private readonly DeliveryService $deliveryService,
        private readonly PaymentService $paymentService,
    ) {
    }

    public function create(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            $products = Product::query()
                ->whereIn('id', collect($data['items'])->pluck('product_id'))
                ->get()
                ->keyBy('id');

            $order = Order::create([
                'user_id' => $data['user_id'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'status' => 'new',
                'total_amount' => 0,
            ]);

            $totalAmount = 0;

            foreach ($data['items'] as $item) {
                $product = $products->get($item['product_id']);
                $price = $product->price;
                $quantity = $item['quantity'];
                $lineTotal = $price * $quantity;

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'price' => $price,
                    'quantity' => $quantity,
                    'line_total' => $lineTotal,
                ]);

                $totalAmount += $lineTotal;
            }

            $order->update([
                'total_amount' => $totalAmount,
            ]);

            $this->deliveryService->create($order, $data['delivery']);
            $this->paymentService->create($order, $data['payment']);

            return $order->load(['items', 'delivery', 'payment']);
        });
    }
}
