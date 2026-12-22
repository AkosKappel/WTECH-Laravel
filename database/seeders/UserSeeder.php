<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UserSeeder extends Seeder
{
    // published in the README, so only for local development
    private const DEFAULT_EMAIL = 'admin@eshop.sk';

    private const DEFAULT_PASSWORD = '123456789';

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $credentials = self::adminCredentials();

        $admin = new User([
            'email' => $credentials['email'],
            'password' => Hash::make($credentials['password']),
            'role' => 'admin',
        ]);
        $admin->save();
    }

    /**
     * The administrator's e-mail and password. Production never gets the published defaults.
     */
    public static function adminCredentials(): array
    {
        $email = config('demo.admin.email') ?: self::DEFAULT_EMAIL;
        $password = config('demo.admin.password') ?: self::DEFAULT_PASSWORD;

        if (app()->isProduction() && ($email === self::DEFAULT_EMAIL || $password === self::DEFAULT_PASSWORD)) {
            throw new RuntimeException('Set your own ADMIN_EMAIL and ADMIN_PASSWORD in .env (then refresh the config cache) before seeding in production.');
        }

        return ['email' => $email, 'password' => $password];
    }
}
