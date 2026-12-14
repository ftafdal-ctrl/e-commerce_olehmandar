<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class OrderNotificationService
{
    public function send(Order $order, string $message): array
    {
        $order->loadMissing('user');
        $failures = [];

        try {
            Mail::raw($message."\n\nPesanan: ".route('orders.show', $order->order_number), function ($mail) use ($order) {
                $mail->to($order->user->email)
                    ->subject('Pembaruan pesanan '.$order->order_number);
            });
        } catch (TransportExceptionInterface $exception) {
            Log::warning('Order email notification could not be delivered.', [
                'order_number' => $order->order_number,
                'exception' => $exception->getMessage(),
            ]);
            $failures[] = 'Email belum dapat dikirim. Periksa konfigurasi SMTP.';
        }

        $token = config('services.whatsapp.token');
        $phoneNumberId = config('services.whatsapp.phone_number_id');
        $apiVersion = config('services.whatsapp.api_version');
        $template = config('services.whatsapp.template');

        if (! $token || ! $phoneNumberId || ! $apiVersion || ! $template) {
            $failures[] = 'WhatsApp belum aktif; konfigurasi WhatsApp Cloud API belum lengkap.';

            return $failures;
        }

        $recipient = preg_replace('/\D+/', '', $order->shipping_phone);
        if (str_starts_with($recipient, '0')) {
            $recipient = '62'.substr($recipient, 1);
        }

        try {
            Http::withToken($token)
                ->acceptJson()
                ->timeout(10)
                ->post("https://graph.facebook.com/{$apiVersion}/{$phoneNumberId}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to' => $recipient,
                    'type' => 'template',
                    'template' => [
                        'name' => $template,
                        'language' => ['code' => config('services.whatsapp.language', 'id')],
                        'components' => [[
                            'type' => 'body',
                            'parameters' => [
                                ['type' => 'text', 'text' => $order->user->name],
                                ['type' => 'text', 'text' => $message],
                            ],
                        ]],
                    ],
                ])->throw();
        } catch (ConnectionException|RequestException $exception) {
            Log::warning('Order WhatsApp notification could not be delivered.', [
                'order_number' => $order->order_number,
                'exception' => $exception->getMessage(),
            ]);
            $failures[] = 'WhatsApp belum dapat dikirim. Periksa konfigurasi dan template WhatsApp.';
        }

        return $failures;
    }
}
