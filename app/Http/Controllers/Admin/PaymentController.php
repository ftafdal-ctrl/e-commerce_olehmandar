<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\OrderNotificationService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(protected OrderNotificationService $notifications)
    {
    }

    public function confirm(Payment $payment)
    {
        $payment->update([
            'status'       => 'confirmed',
            'confirmed_at' => now(),
        ]);

        $payment->order->update(['status' => 'processing']);
        $failures = $this->notifications->send(
            $payment->order,
            'Pembayaran pesanan ' . $payment->order->order_number . ' telah dikonfirmasi. Pesanan sedang diproses.'
        );

        return back()->with('success', 'Pembayaran berhasil dikonfirmasi. Pesanan masuk ke proses.')
            ->with('warning', $failures ? implode(' ', $failures) : null);
    }

    public function reject(Request $request, Payment $payment)
    {
        $request->validate(['rejection_reason' => 'required|string|max:300']);

        $payment->update([
            'status'           => 'rejected',
            'rejection_reason' => $request->rejection_reason,
        ]);

        $failures = $this->notifications->send(
            $payment->order,
            'Bukti pembayaran pesanan ' . $payment->order->order_number . ' ditolak. Alasan: ' . $request->rejection_reason
        );

        return back()->with('success', 'Pembayaran ditolak.')
            ->with('warning', $failures ? implode(' ', $failures) : null);
    }
}
