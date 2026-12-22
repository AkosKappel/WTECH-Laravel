<?php

namespace App\Support;

use App\Exceptions\OutOfStockException;
use App\Models\DiscountCode;
use App\Models\Order;
use App\Models\Smartphone;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Turns the cart into an order: takes the phones out of stock and uses up the discount code,
 * all or nothing. Prices and stock are read again here, never taken from the cart.
 */
class PlaceOrder
{
    public function __construct(private Cart $cart) {}

    /**
     * @param  User|null  $customer  the signed-in customer, null for a guest
     * @param  array  $guestDetails  a guest's address and e-mail
     *
     * @throws OutOfStockException
     */
    public function __invoke(?User $customer, array $guestDetails, string $delivery, string $payment): Order
    {
        $counts = $this->cart->content()->pluck('qty', 'id');

        return DB::transaction(function () use ($customer, $guestDetails, $delivery, $payment, $counts) {
            // lock the rows so two orders can't sell the same last piece
            $smartphones = Smartphone::whereKey($counts->keys())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $total = $this->total($counts, $smartphones);
            [$code, $discount] = $this->useDiscountCode($total, $customer, $guestDetails['email'] ?? null);

            // every guest order gets its own record, also with an e-mail used before: nobody has
            // proven the address is theirs, so they must not see or change each other's details
            $customer ??= User::create($guestDetails);

            $order = Order::create([
                'subtotal' => round($total, 2),
                'discount' => $discount,
                'discount_code' => $code?->code,
                'total_price' => round($total - $discount, 2),
                'delivery_method' => $delivery,
                'payment_method' => $payment,
                'user_id' => $customer->id,
                ...$customer->only([...Address::FIELDS, 'email']),
            ]);

            foreach ($counts as $id => $count) {
                $order->smartphones()->attach($id, ['count' => $count, 'price' => $smartphones[$id]->current_price]);
                $smartphones[$id]->decrement('quantity', $count);
            }

            return $order;
        });
    }

    private function total(Collection $counts, Collection $smartphones): float
    {
        return $counts->map(function (int $count, int $id) use ($smartphones) {
            $smartphone = $smartphones->get($id)
                ?? throw new OutOfStockException(__('A product in your cart is no longer available. Please remove it.'));
            if ($smartphone->quantity < $count) {
                throw new OutOfStockException(__('Only :count × :name left in stock. Please update your cart.', [
                    'count' => (int) $smartphone->quantity, 'name' => $smartphone->name,
                ]));
            }

            return $smartphone->current_price * $count;
        })->sum();
    }

    /**
     * The code from the cart, checked again against the prices just locked.
     *
     * @return array{DiscountCode|null, float} the code and what it takes off
     */
    private function useDiscountCode(float $total, ?User $customer, ?string $guestEmail): array
    {
        $code = $this->cart->discountCode();
        if ($code) {
            $code = DiscountCode::whereKey($code->id)->lockForUpdate()->first();
        }
        if (! $code || $code->problem($total, $customer, $guestEmail) !== null) {
            return [null, 0];
        }
        $discount = $code->discountFor($total);
        $code->increment('used_count');

        return [$code, $discount];
    }
}
