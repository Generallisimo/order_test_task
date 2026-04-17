<?php

namespace App\Services;

use App\Models\Order;

class PaymentService
{
    public function create(Order $order, array $paymentData): void
    {
        $order->payment()->create([
            'payment_type' => $paymentData['type'],
            'credit_provider' => $paymentData['credit_provider'] ?? null,
            'credit_term_months' => $paymentData['credit_term_months'] ?? null,
            'status' => 'pending',
        ]);
    }
}
