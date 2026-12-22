<?php

namespace Tests\Feature\Support;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ClientAddressTest extends TestCase
{
    public function test_a_visitor_cannot_choose_their_address()
    {
        Route::get('/test-ip', fn () => request()->ip().' '.request()->getScheme());

        $this->call('GET', '/test-ip', server: [
            'REMOTE_ADDR' => '203.0.113.7',
            'HTTP_X_FORWARDED_FOR' => '198.51.100.1, 203.0.113.7',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ])->assertSeeText('203.0.113.7 https');
    }
}
