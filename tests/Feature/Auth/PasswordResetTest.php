<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered()
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_a_reset_link_with_a_malformed_email_still_opens()
    {
        $this->get('/reset-password/token?email[]=a')->assertOk();
        $this->get('/reset-password/token?email=jana@example.com')->assertOk()->assertSee('jana@example.com');
    }

    public function test_reset_page_says_emails_are_off_only_when_they_are()
    {
        $notice = 'E-mails are turned off in this demo';

        $this->get('/forgot-password')->assertSee($notice);

        config(['mail.default' => 'smtp']);
        $this->get('/forgot-password')->assertDontSee($notice);
    }

    public function test_reset_password_link_can_be_requested()
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_screen_can_be_rendered()
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token()
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response->assertSessionHasNoErrors();

            return true;
        });
    }

    public function test_reset_password_email_is_translated()
    {
        $user = User::factory()->create();

        foreach ([
            'de' => ['Setzen Sie Ihr Passwort zurück', 'Passwort zurücksetzen'],
            'sk' => ['Obnovte si heslo', 'Obnoviť heslo'],
        ] as $locale => [$subject, $action]) {
            app()->setLocale($locale);

            $mail = (new ResetPassword('token'))->toMail($user);

            $this->assertSame($subject, $mail->subject, $locale);
            $this->assertSame($action, $mail->actionText, $locale);
        }
    }
}
