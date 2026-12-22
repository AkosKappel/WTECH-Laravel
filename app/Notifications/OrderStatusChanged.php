<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a customer that the shop changed the status of their order.
 * Holds plain values instead of the model, so it reports the status as it was set.
 */
class OrderStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    private array $data;

    public function __construct(Order $order)
    {
        $this->data = [
            'order_id' => $order->id,
            'number' => $order->number,
            'status' => $order->status,
        ];
    }

    /** Guests have no notifications page, so they only get the e-mail. */
    public function via($notifiable): array
    {
        return $notifiable->password === null ? ['mail'] : ['database', 'mail'];
    }

    public function toArray($notifiable): array
    {
        return $this->data;
    }

    public function toMail($notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject(self::message($this->data))
            ->line(self::message($this->data));

        // the order page needs an account
        return $notifiable->password === null ? $mail : $mail->action(__('View order'), self::url($this->data));
    }

    /**
     * The change as one sentence in the current language; also used by the notifications page.
     */
    public static function message(array $data): string
    {
        return __('Your order :number is now ":status".', ['number' => $data['number'], 'status' => Order::statusLabel($data['status'])]);
    }

    public static function url(array $data): string
    {
        return route('orders.show', $data['order_id']);
    }

    public static function icon(array $data): string
    {
        return $data['status'] === Order::CANCELLED ? 'x' : 'check';
    }
}
