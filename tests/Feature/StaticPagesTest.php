<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaticPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_static_page_renders_in_every_language()
    {
        $pages = ['about', 'contact', 'shipping', 'payment-methods', 'returns', 'terms', 'privacy'];

        foreach (['', '/de', '/sk'] as $prefix) {
            foreach ($pages as $page) {
                $this->get("$prefix/$page")->assertOk();
            }
        }
    }

    public function test_the_privacy_page_names_cloudflare()
    {
        $this->get('/privacy')->assertOk()->assertSee('Cloudflare routes the connection');
        $this->get('/de/privacy')->assertOk()->assertSee('Cloudflare leitet die Verbindung');
    }
}
