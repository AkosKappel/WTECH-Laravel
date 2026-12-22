<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register()
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/');
    }

    public function test_registering_with_the_email_of_a_guest_order_does_not_open_its_details()
    {
        $guest = $this->guest();

        $this->post('/register', ['email' => $guest->email, 'password' => 'secret-pass-123'])->assertRedirect('/');

        $this->assertAuthenticated();
        $this->assertNotSame($guest->id, auth()->id());
        $this->assertNull($guest->fresh()->password);
        $this->get('/profile')->assertOk()->assertDontSee('Hlavná ulica');
    }

    public function test_an_account_works_next_to_a_guest_order_with_the_same_email()
    {
        $guest = $this->guest();
        $user = User::factory()->create(['email' => $guest->email, 'password' => Hash::make('secret-pass-123')]);

        $this->post('/login', ['email' => $guest->email, 'password' => 'secret-pass-123']);
        $this->assertAuthenticatedAs($user);
        $this->post('/confirm-password', ['password' => 'secret-pass-123'])->assertSessionHasNoErrors();
        $this->put('/profile', ['email' => $guest->email, 'first_name' => 'Jana'])->assertSessionHasNoErrors();
        $this->assertTrue(Password::getUser(['email' => $guest->email])->is($user));
    }

    public function test_an_email_belongs_to_one_registered_account()
    {
        $user = User::factory()->create();

        $this->post('/register', ['email' => $user->email, 'password' => 'secret-pass-123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_a_guest_cannot_finish_registering_once_the_email_has_an_account()
    {
        $guest = $this->guest();
        User::factory()->create(['email' => $guest->email]);

        $this->withSession(['finishRegisterUserId' => $guest->id])
            ->post('/finishRegister', ['password' => 'secret-pass-123', 'password_confirmation' => 'secret-pass-123'])
            ->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    /** A customer who ordered without an account. */
    private function guest(): User
    {
        return User::factory()->create(['email' => 'jana@example.com', 'password' => null, 'street' => 'Hlavná ulica']);
    }
}
