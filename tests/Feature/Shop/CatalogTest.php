<?php

namespace Tests\Feature\Shop;

use App\Models\Image;
use App\Models\Order;
use App\Models\Smartphone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_shows_best_selling_phones()
    {
        $phones = Smartphone::factory()->count(3)->has(Image::factory())->create();

        $response = $this->get('/');

        $response->assertOk();
        foreach ($phones as $phone) {
            $response->assertSee($phone->name);
        }
    }

    public function test_product_cards_link_straight_to_the_product_url()
    {
        $phone = Smartphone::factory()->create(['name' => 'Nebula Phone X']);

        $this->get('/smartphones')->assertSee('href="'.route('details', $phone).'"', false);
        $this->get(route('details', $phone))->assertOk();
    }

    public function test_homepage_shows_one_storage_variant_per_model()
    {
        Smartphone::factory()->has(Image::factory())->create(['name' => 'Nebula Phone X 8GB/128GB', 'price' => 500]);
        Smartphone::factory()->has(Image::factory())->create(['name' => 'Nebula Phone X 8GB/256GB', 'price' => 600]);

        $this->get('/')->assertSee('Nebula Phone X 8GB/256GB')->assertDontSee('Nebula Phone X 8GB/128GB');
    }

    public function test_best_selling_ranks_by_recent_sales_and_skips_unshowable_phones()
    {
        [$top, $second, $cheapUnsold, $oldSeller, $flagship] = Smartphone::factory()->count(5)->has(Image::factory())
            ->sequence(['price' => 100], ['price' => 100], ['price' => 200], ['price' => 300], ['price' => 1500])
            ->create();
        Smartphone::factory()->has(Image::factory())->create(['quantity' => 0]);
        Smartphone::factory()->create(); // no image

        $this->order([$second->id => 1, $top->id => 2]);
        $this->order([$second->id => 1, $top->id => 1]);
        $this->order([$oldSeller->id => 50])->forceFill(['created_at' => now()->subDays(91)])->save();

        // phones not sold recently keep the list full, flagships first
        $this->assertEquals(
            [$top->id, $second->id, $flagship->id, $oldSeller->id, $cheapUnsold->id],
            Smartphone::bestSelling()->pluck('id')->all()
        );
    }

    public function test_malformed_parameters_are_ignored_instead_of_failing()
    {
        $phone = Smartphone::factory()->create(['name' => 'Nebula Phone X']);

        foreach (['q[]=a', 'brand[][]=a', 'sort[]=name', 'page[]=2', 'page=9223372036854775807', 'page=99999999999999999999', 'search[]=a'] as $query) {
            $this->getJson('/api/smartphones?'.$query)->assertOk()->assertJsonPath('data.0.id', $phone->id);
            $this->followingRedirects()->get('/smartphones?'.$query)->assertOk()->assertSee('Nebula Phone X');
        }
        $this->getJson('/api/smartphones?q=nebula%FF')->assertOk();
        $this->getJson('/search/suggest?q[]=nebula')->assertOk();
        $this->get('/orders/99999999999999999999/invoice')->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin?q[]=a&sort[]=name&page=9223372036854775807')->assertOk();
        $this->get('/admin/translations?q[]=a')->assertOk();
    }

    private function order(array $counts): Order
    {
        $order = Order::create([
            'total_price' => 100,
            'user_id' => User::factory()->create()->id,
            'delivery_method' => 'courier',
            'payment_method' => 'card',
        ]);
        foreach ($counts as $id => $count) {
            $order->smartphones()->attach($id, ['count' => $count, 'price' => 100]);
        }

        return $order;
    }

    public function test_catalog_lists_phones()
    {
        $phones = Smartphone::factory()->count(2)->create();

        $this->get('/smartphones')->assertOk()->assertSee($phones[0]->name)->assertSee($phones[1]->name);
    }

    public function test_catalog_filters_by_brand()
    {
        $wanted = Smartphone::factory()->create(['name' => 'Alpha Wanted']);
        Smartphone::factory()->create(['name' => 'Beta Other']);

        $this->followingRedirects()
            ->get('/smartphones?brand='.Str::slug($wanted->brand->name))
            ->assertOk()
            ->assertSee('Alpha Wanted')
            ->assertDontSee('Beta Other');
    }

    public function test_search_finds_phone_by_name()
    {
        Smartphone::factory()->create(['name' => 'Nebula Phone X']);
        Smartphone::factory()->create(['name' => 'Beta Other']);

        $this->followingRedirects()
            ->get('/smartphones?q=nebula')
            ->assertOk()
            ->assertSee('Nebula Phone X')
            ->assertDontSee('Beta Other');
    }

    public function test_search_suggestions_return_json()
    {
        Smartphone::factory()->create(['name' => 'Nebula Phone X']);
        Smartphone::factory()->create(['name' => 'Beta Other']);

        $this->getJson('/search/suggest?q=nebula')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('results.0.name', 'Nebula Phone X');
    }

    public function test_navigation_marks_the_current_section()
    {
        $this->get('/smartphones')
            ->assertSee('Skip to content')
            ->assertSee('<a href="'.route('smartphones').'"  aria-current="page"', false)
            ->assertDontSee('<a href="'.route('about').'"  aria-current="page"', false);
    }

    public function test_product_page_shows_the_phone()
    {
        $phone = Smartphone::factory()->create();

        $this->get(route('details', $phone))->assertOk()->assertSee($phone->name);
    }

    public function test_product_urls_carry_the_name_and_old_links_redirect()
    {
        $phone = Smartphone::factory()->create(['name' => 'Nebula Phone X']);
        $url = '/smartphones/'.$phone->id.'-nebula-phone-x';

        $this->assertSame(url($url), route('details', $phone));
        $this->get($url)->assertOk();
        $this->get('/smartphones/'.$phone->id)->assertRedirect($url)->assertStatus(301);
        $this->get('/smartphones/'.$phone->id.'-old-name')->assertRedirect($url);
    }

    public function test_product_page_has_link_preview_tags()
    {
        $phone = Smartphone::factory()->create(['name' => 'Nebula Phone X']);
        Image::factory()->for($phone)->create(['source' => '/images/products/nebula.svg']);
        Image::factory()->for($phone)->create(['source' => '/images/nebula.jpg']);

        $this->get(route('details', $phone))
            ->assertSee('<meta property="og:title" content="Nebula Phone X | SmartTech" />', false)
            // social sites can't render SVG, so the first photo is used
            ->assertSee('<meta property="og:image" content="'.asset('images/nebula.jpg').'" />', false);
    }

    public function test_product_page_has_structured_data()
    {
        $phone = Smartphone::factory()->create(['name' => 'Nebula Phone X', 'price' => 1234.5, 'quantity' => 0]);

        $this->get(route('details', $phone))
            ->assertSee('<link rel="canonical" href="'.route('details', $phone).'" />', false)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('"price":"1234.50"', false)
            ->assertSee('OutOfStock');
    }

    public function test_filtered_catalog_is_not_indexed()
    {
        $this->get('/smartphones')->assertDontSee('name="robots"', false);

        $this->get('/smartphones?q=nebula')
            ->assertSee('<meta name="robots" content="noindex,follow" />', false)
            ->assertSee('<link rel="canonical" href="'.route('smartphones').'?q=nebula" />', false);
    }

    public function test_a_single_brand_has_its_own_page()
    {
        $wanted = Smartphone::factory()->create(['name' => 'Alpha Wanted']);
        $other = Smartphone::factory()->create(['name' => 'Beta Other']);
        [$slug, $otherSlug] = [Str::slug($wanted->brand->name), Str::slug($other->brand->name)];

        $this->get("/smartphones/brand/$slug")
            ->assertOk()
            ->assertSee('Alpha Wanted')
            ->assertDontSee('Beta Other')
            ->assertSee($wanted->brand->name.' smartphones')
            ->assertSee('<link rel="canonical" href="'.route('smartphones.brand', $slug).'" />', false)
            ->assertDontSee('name="robots"', false);

        // other filters stay in the query string, and such pages are not indexed
        $this->get("/smartphones/brand/$slug?stock=in")->assertOk()->assertSee('noindex,follow');
    }

    public function test_brand_urls_have_one_spelling()
    {
        [$first, $second] = Smartphone::factory()->count(2)->create()->map(fn ($phone) => Str::slug($phone->brand->name))->sort()->values()->all();

        $this->get("/smartphones?brand=$first&stock=in")->assertRedirect("/smartphones/brand/$first?stock=in");
        $this->get('/smartphones?brand[]='.$first)->assertRedirect("/smartphones/brand/$first");
        $this->get('/smartphones/brand/'.Str::upper($first))->assertRedirect("/smartphones/brand/$first");
        $this->get("/smartphones/brand/$first?brand=$second")->assertRedirect("/smartphones?brand=$first,$second");
        $this->get("/smartphones?brand=$first,$second")->assertOk();
        $this->get("/de/smartphones?brand=$first")->assertRedirect("/de/smartphones/brand/$first");
        $this->get('/smartphones/brand/no-such-brand')->assertNotFound();
    }

    public function test_price_ranges_count_phones_and_toggle()
    {
        Smartphone::factory()->count(2)->create(['price' => 150]);
        Smartphone::factory()->create(['price' => 500]);

        $bands = fn ($query) => collect($this->get('/smartphones'.$query)->assertOk()->viewData('priceBands'))->keyBy('value');

        $this->assertSame([2, 0, 1, 0, 0], $bands('')->pluck('count')->all());
        $this->assertSame(url('/smartphones?price=400-700'), $bands('')['400-700']['url']);
        // the counts ignore the current range, and choosing it again removes it
        $this->assertSame([2, 0, 1, 0, 0], $bands('?price=400-700')->pluck('count')->all());
        $this->assertTrue($bands('?price=400-700')['400-700']['selected']);
        $this->assertSame(url('/smartphones'), $bands('?price=400-700')['400-700']['url']);
    }

    public function test_recommended_sort_prefers_stock_then_sales_then_reviews()
    {
        [$soldOut, $plain, $reviewed, $sold] = Smartphone::factory()->count(4)
            ->sequence(['quantity' => 0], ['quantity' => 5], ['quantity' => 5], ['quantity' => 5])->create();
        $this->order([$soldOut->id => 9, $sold->id => 1]);
        $reviewed->reviews()->create(['user_id' => User::factory()->create()->id, 'rating' => 5, 'body' => 'Great']);

        $this->assertSame(
            [$sold->id, $reviewed->id, $plain->id, $soldOut->id],
            $this->get('/smartphones?sort=recommended')->assertOk()->viewData('smartphones')->pluck('id')->all()
        );
    }

    public function test_search_without_results_suggests_a_spelling()
    {
        // no brand: a random factory brand name could lift the fuzzy score over the threshold
        Smartphone::factory()->create(['name' => 'Samsung Galaxy S24', 'brand_id' => null]);

        $this->get('/smartphones?q='.rawurlencode('samsnug galxy'))
            ->assertSee('No results found')
            ->assertSee('?q=samsung%20galaxy', false);
    }

    public function test_sitemap_lists_pages_and_products()
    {
        $phone = Smartphone::factory()->create();

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml')
            ->assertSee('<loc>'.route('about').'</loc>', false)
            ->assertSee('<loc>'.route('details', $phone).'</loc>', false)
            ->assertSee('<loc>'.route('smartphones.brand', Str::slug($phone->brand->name)).'</loc>', false)
            ->assertSee('<loc>'.url('/de/smartphones/'.$phone->getRouteKey()).'</loc>', false);
    }

    public function test_unknown_product_url_suggests_similar_phones()
    {
        Smartphone::factory()->create(['name' => 'Nebula Phone X']);

        $this->get('/smartphones/nebula-phone')->assertNotFound()->assertSee('Nebula Phone X');
    }
}
