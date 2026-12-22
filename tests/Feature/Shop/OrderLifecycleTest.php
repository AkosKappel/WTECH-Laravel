<?php

namespace Tests\Feature\Shop;

use App\Models\DiscountCode;
use App\Models\Order;
use App\Models\Smartphone;
use App\Models\User;
use App\Notifications\OrderStatusChanged;
use App\Notifications\WishlistAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OrderLifecycleTest extends TestCase
{
    use RefreshDatabase;

    /** An order of two pieces, after which the given stock is left. */
    private function order(array $attributes = [], int $stock = 3): Order
    {
        $order = Order::create($attributes + [
            'total_price' => 200,
            'user_id' => User::factory()->create()->id,
            'delivery_method' => 'Courier Delivery',
            'payment_method' => 'Credit Card',
        ]);
        $order->smartphones()->attach(Smartphone::factory()->create(['quantity' => $stock]), ['count' => 2, 'price' => 100]);

        return $order;
    }

    private function adminSets(Order $order, string $status)
    {
        return $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->patch(route('admin.orders.status', $order), ['status' => $status]);
    }

    private function stock(Order $order): int
    {
        return $order->smartphones()->first()->quantity;
    }

    public function test_cancelling_returns_the_phones_to_stock_once()
    {
        $order = $this->order();

        $this->adminSets($order, 'cancelled')->assertSessionHasNoErrors();
        $this->assertSame(5, $this->stock($order));

        $this->adminSets($order, 'cancelled')->assertSessionHasErrors('status');
        // a request that loaded the order before it was cancelled
        $this->assertFalse($order->changeStatus('cancelled'));
        $this->assertSame(5, $this->stock($order));
    }

    public function test_orders_only_move_forward_and_end_when_delivered_or_cancelled()
    {
        $order = $this->order();
        $this->adminSets($order, 'shipped')->assertSessionHasNoErrors();
        $this->adminSets($order, 'paid')->assertSessionHasErrors('status');
        $this->adminSets($order, 'delivered')->assertSessionHasNoErrors();
        $this->adminSets($order, 'cancelled')->assertSessionHasErrors('status');

        $this->assertSame('delivered', $order->fresh()->status);
        $this->assertSame(3, $this->stock($order));

        $cancelled = $this->order(['status' => 'cancelled']);
        $this->adminSets($cancelled, 'new')->assertSessionHasErrors('status');
    }

    public function test_cancelling_gives_the_discount_code_back()
    {
        $code = DiscountCode::create(['code' => 'ONCE', 'type' => 'fixed', 'value' => 10, 'per_customer_limit' => 1]);
        $code->increment('used_count');
        $order = $this->order(['discount_code' => 'ONCE', 'discount' => 10]);
        $this->assertNotNull($code->fresh()->problem(500, $order->user));

        $this->adminSets($order, 'cancelled');

        $this->assertSame(0, $code->fresh()->used_count);
        $this->assertNull($code->fresh()->problem(500, $order->user));
    }

    public function test_cancelling_an_order_of_a_sold_out_phone_alerts_its_wishlist()
    {
        Notification::fake();
        $order = $this->order(stock: 0);
        $fan = User::factory()->create();
        $fan->wishlist()->attach($order->smartphones()->first());

        $this->adminSets($order, 'cancelled');

        Notification::assertSentTo($fan, WishlistAlert::class);
    }

    public function test_customers_hear_about_a_new_status()
    {
        $order = $this->order();
        $this->adminSets($order, 'shipped');

        $this->actingAs($order->user)->get(route('notifications'))
            ->assertOk()
            ->assertSee('Your order '.$order->number.' is now "Shipped".')
            ->assertSee(route('orders.show', $order));
    }

    public function test_guests_hear_by_email_only_and_refused_changes_send_nothing()
    {
        Notification::fake();
        $guest = User::factory()->create(['password' => null]);
        $order = $this->order(['user_id' => $guest->id]);

        $this->adminSets($order, 'delivered');
        $this->adminSets($order, 'shipped');

        Notification::assertSentToTimes($guest, OrderStatusChanged::class, 1);
        Notification::assertSentTo($guest, OrderStatusChanged::class, fn ($notification, $channels) => $channels === ['mail']);
    }

    public function test_cancelled_orders_do_not_count_as_sales()
    {
        $order = $this->order(['status' => 'cancelled']);
        $phone = $order->smartphones()->first();
        $phone->reviews()->create(['user_id' => $order->user_id, 'rating' => 5]);

        $this->get(route('details', $phone))->assertDontSee('Verified purchase');
        $this->assertNull(Smartphone::whereKey($phone)->withSum(['orders as units_sold' => fn ($orders) => $orders->notCancelled()], 'order_smartphone.count')->first()->units_sold);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin/orders')
            ->assertOk()
            ->assertSee('€0.00')
            ->assertDontSee('2 sold');
    }

    public function test_customers_cancel_their_own_order_until_it_is_shipped()
    {
        Notification::fake();
        $order = $this->order(['status' => 'paid']);
        $this->post(route('orders.cancel', $order))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->post(route('orders.cancel', $order))->assertNotFound();

        $this->actingAs($order->user)->get(route('orders.show', $order))->assertSee('Cancel order');
        $this->actingAs($order->user)->post(route('orders.cancel', $order))->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(5, $this->stock($order));
        $this->actingAs($order->user)->get(route('orders.show', $order))->assertDontSee('Cancel order');
        // customers know what they just did themselves
        Notification::assertNothingSentTo($order->user);

        $shipped = $this->order(['status' => 'shipped']);
        $this->actingAs($shipped->user)->post(route('orders.cancel', $shipped))->assertSessionHasErrors('status');
        $this->assertSame('shipped', $shipped->fresh()->status);
        $this->assertSame(3, $this->stock($shipped));
    }

    public function test_orders_keep_the_details_they_were_placed_with()
    {
        $customer = User::factory()->create(['first_name' => 'Jana', 'last_name' => 'Nováková', 'street' => 'Hlavná', 'descriptive_number' => '12']);
        $this->actingAs($customer);
        $this->post('/cart', ['id' => Smartphone::factory()->create()->id, 'quantity' => 1]);
        $this->get('/cart');
        $this->post('/delivery', ['transport' => 'Courier Delivery']);
        $this->post('/payment', ['payment' => 'Cash on Delivery'])->assertRedirect(route('order.complete'));
        // placed before the details were stored with the order
        $old = $this->order(['user_id' => $customer->id]);

        $customer->update(['street' => 'Nová', 'first_name' => 'Eva']);

        foreach (['orders.show', 'orders.invoice'] as $route) {
            $this->get(route($route, $customer->orders()->oldest('id')->first()))->assertSee('Jana Nováková')->assertSee('Hlavná 12')->assertDontSee('Nová 12');
            $this->get(route($route, $old))->assertSee('Eva Nováková')->assertSee('Nová 12');
        }
    }

    public function test_the_invoice_is_only_for_the_customer_admins_and_the_guest_who_just_ordered()
    {
        $order = $this->order(['subtotal' => 220, 'discount' => 20, 'discount_code' => 'DEMO20']);
        $invoice = route('orders.invoice', $order);

        $this->get($invoice)->assertNotFound();
        $this->withSession(['lastOrderId' => $order->id])->get($invoice)
            ->assertOk()
            ->assertSee($order->number)
            ->assertSeeInOrder(['€220.00', 'DEMO20', '€20.00', '€200.00']);
        $this->flushSession();

        $this->actingAs(User::factory()->create())->get($invoice)->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get($invoice)->assertOk();
        $this->actingAs($order->user)->get($invoice)->assertOk();

        $order->changeStatus('cancelled');
        $this->actingAs($order->user)->get($invoice)->assertNotFound();
        $this->actingAs($order->user)->get(route('orders.show', $order))->assertDontSee($invoice);
    }
}
