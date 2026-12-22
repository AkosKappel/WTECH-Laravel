<?php

namespace Tests\Feature\Shop;

use App\Facades\Cart;
use App\Models\DiscountCode;
use App\Models\Order;
use App\Models\Smartphone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function address(array $overrides = [])
    {
        return array_merge([
            'first_name' => 'Jana',
            'last_name' => 'Nováková',
            'phone_number' => '+421 900 123 456',
            'email' => 'jana@example.com',
            'street' => 'Hlavná',
            'descriptive_number' => '12',
            'city' => 'Bratislava',
            'country' => 'Slovakia',
        ], $overrides);
    }

    private function checkoutUpToPayment(array $overrides = [])
    {
        $this->get('/cart')->assertOk();
        $this->put('/address', $this->address($overrides))->assertRedirect(route('delivery'));
        $this->post('/delivery', ['transport' => 'Courier Delivery'])->assertRedirect(route('payment'));
    }

    public function test_guest_can_order_and_stock_goes_down()
    {
        $phone = Smartphone::factory()->create(['price' => 199.99, 'quantity' => 5]);
        $this->post('/cart', ['id' => $phone->id, 'quantity' => 2]);

        $this->checkoutUpToPayment();
        $this->post('/payment', ['payment' => 'Cash on Delivery'])->assertRedirect(route('order.complete'));

        $user = User::firstWhere('email', 'jana@example.com');
        $this->assertNotNull($user);
        $this->assertNull($user->password);
        $order = Order::firstWhere('user_id', $user->id);
        $this->assertEqualsWithDelta(399.98, $order->total_price, 0.001);
        $this->assertDatabaseHas('order_smartphone', ['order_id' => $order->id, 'smartphone_id' => $phone->id, 'count' => 2]);
        $this->assertEquals(3, $phone->fresh()->quantity);
        $this->assertEquals(0, Cart::count());
        $this->get(route('order.complete'))->assertOk();
    }

    public function test_amounts_are_stored_to_the_cent()
    {
        $phone = Smartphone::factory()->create(['price' => 0.1, 'quantity' => 5]);
        $this->post('/cart', ['id' => $phone->id, 'quantity' => 3]);

        $this->checkoutUpToPayment();
        $this->post('/payment', ['payment' => 'Cash on Delivery']);

        // raw column values: floating point would sum these to 0.30000000000000004
        $this->assertSame('0.30', DB::table('orders')->value('total_price'));
        $this->assertSame('0.10', DB::table('order_smartphone')->value('price'));
        $this->assertSame('0.30', DB::table('order_smartphone')->selectRaw('sum(price * count) as total')->value('total'));
    }

    public function test_payment_with_an_empty_cart_goes_back_to_the_cart()
    {
        $this->checkoutUpToPayment();

        $this->post('/payment', ['payment' => 'Cash on Delivery'])
            ->assertRedirect(route('cart'))
            ->assertSessionHasErrors('cart');
        $this->assertEquals(0, Order::count());
    }

    public function test_order_is_refused_when_stock_ran_out_meanwhile()
    {
        $phone = Smartphone::factory()->create(['quantity' => 5]);
        $this->post('/cart', ['id' => $phone->id, 'quantity' => 2]);
        $phone->update(['quantity' => 1]);

        $this->checkoutUpToPayment();
        $this->post('/payment', ['payment' => 'Cash on Delivery'])
            ->assertRedirect(route('cart'))
            ->assertSessionHasErrors('cart');

        $this->assertEquals(0, Order::count());
        $this->assertEquals(1, $phone->fresh()->quantity);
    }

    public function test_a_changed_price_sends_the_customer_back_to_the_cart_first()
    {
        $phone = Smartphone::factory()->create(['price' => 100, 'sale_price' => 80, 'sale_ends_at' => now()->addHour()]);
        $this->post('/cart', ['id' => $phone->id, 'quantity' => 2]);
        $this->checkoutUpToPayment();
        $this->travel(2)->hours();

        $this->post('/payment', ['payment' => 'Cash on Delivery'])
            ->assertRedirect(route('cart'))
            ->assertSessionHasErrors('cart');
        $this->assertSame(0, Order::count());

        $this->get('/cart')->assertSee('The total of your cart has changed')->assertSee('€200.00')->assertDontSee('€160.00');
        $this->post('/payment', ['payment' => 'Cash on Delivery'])->assertRedirect(route('order.complete'));
        $this->assertEqualsWithDelta(200, Order::sole()->total_price, 0.001);
    }

    public function test_a_code_that_stopped_applying_sends_the_customer_back_to_the_cart_first()
    {
        $code = DiscountCode::create(['code' => 'DEMO10', 'type' => 'percent', 'value' => 10]);
        $phone = Smartphone::factory()->create(['price' => 100]);
        $this->post('/cart', ['id' => $phone->id, 'quantity' => 1]);
        $this->post('/cart/code', ['code' => 'DEMO10']);
        $this->checkoutUpToPayment();
        $code->update(['active' => false]);

        $this->post('/payment', ['payment' => 'Cash on Delivery'])->assertRedirect(route('cart'))->assertSessionHasErrors('cart');
        $this->assertSame(0, Order::count());

        $this->get('/cart')->assertSee('This code has expired.')->assertSee('€100.00');
        $this->post('/payment', ['payment' => 'Cash on Delivery'])->assertRedirect(route('order.complete'));
        $this->assertEqualsWithDelta(100, Order::sole()->total_price, 0.001);
    }

    public function test_a_form_sent_twice_orders_once()
    {
        $this->assertSame(10, Route::getRoutes()->getByName('payment.store')->locksFor());
        $phone = Smartphone::factory()->create(['quantity' => 5]);
        $this->post('/cart', ['id' => $phone->id, 'quantity' => 2]);
        $this->checkoutUpToPayment();

        $this->post('/payment', ['payment' => 'Cash on Delivery'])->assertRedirect(route('order.complete'));
        $this->post('/payment', ['payment' => 'Cash on Delivery'])->assertRedirect(route('order.complete'));

        $this->assertSame(1, Order::count());
        $this->assertEquals(3, $phone->fresh()->quantity);
    }

    public function test_unknown_delivery_method_is_rejected()
    {
        $this->post('/delivery', ['transport' => 'Teleport'])->assertSessionHasErrors('transport');
    }

    public function test_guest_cannot_use_the_email_of_a_registered_account()
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->put('/address', $this->address(['email' => 'taken@example.com']))->assertSessionHasErrors('email');
    }

    public function test_guest_can_create_an_account_after_ordering()
    {
        $phone = Smartphone::factory()->create();
        $this->post('/cart', ['id' => $phone->id, 'quantity' => 1]);
        $this->checkoutUpToPayment();
        $this->post('/payment', ['payment' => 'Cash on Delivery', 'create_account' => '1']);

        $this->post('/finishRegister', ['password' => 'secret-pass-123', 'password_confirmation' => 'secret-pass-123'])
            ->assertRedirect(route('order.complete'));

        $this->assertAuthenticated();
        $this->assertNotNull(User::firstWhere('email', 'jana@example.com')->password);
    }

    public function test_guests_with_the_same_email_do_not_share_details()
    {
        $phone = Smartphone::factory()->create(['quantity' => 5]);
        foreach (['Prvá ulica', 'Druhá ulica'] as $street) {
            $this->flushSession();
            $this->post('/cart', ['id' => $phone->id, 'quantity' => 1]);
            $this->checkoutUpToPayment(['street' => $street]);
            $this->post('/payment', ['payment' => 'Cash on Delivery'])->assertRedirect(route('order.complete'));
        }

        [$first, $second] = Order::orderBy('id')->get()->all();
        $this->assertNotSame($first->user_id, $second->user_id);
        $this->assertSame('Prvá ulica', $first->user->street);
        $this->assertSame('Druhá ulica', $second->user->street);
    }
}
