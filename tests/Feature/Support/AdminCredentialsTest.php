<?php

namespace Tests\Feature\Support;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AdminCredentialsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_seeded_admin_uses_the_configured_login()
    {
        config(['demo.admin' => ['email' => 'owner@example.com', 'password' => 'a-long-private-password']]);

        $this->seed(UserSeeder::class);

        $admin = User::where('role', 'admin')->sole();
        $this->assertSame('owner@example.com', $admin->email);
        $this->assertTrue(Hash::check('a-long-private-password', $admin->password));
    }

    public function test_production_refuses_missing_or_published_credentials()
    {
        $this->app['env'] = 'production';

        foreach ([[null, null], ['owner@example.com', '123456789'], ['admin@eshop.sk', 'a-long-private-password']] as [$email, $password]) {
            config(['demo.admin' => compact('email', 'password')]);

            try {
                UserSeeder::adminCredentials();
                $this->fail('The default credentials were accepted in production.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('ADMIN_PASSWORD', $e->getMessage());
            }
        }
    }

    public function test_the_demo_reset_stops_before_deleting_anything()
    {
        $user = User::factory()->create();
        $this->app['env'] = 'production';
        config(['demo.admin' => ['email' => null, 'password' => null]]);

        try {
            $this->artisan('demo:reset', ['--force' => true])->run();
            $this->fail('The reset ran without its own admin login.');
        } catch (RuntimeException) {
            $this->assertModelExists($user);
        }
    }
}
