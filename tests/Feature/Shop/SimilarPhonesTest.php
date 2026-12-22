<?php

namespace Tests\Feature\Shop;

use App\Models\Smartphone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimilarPhonesTest extends TestCase
{
    use RefreshDatabase;

    private function phone(string $name, float $price, array $attributes = []): Smartphone
    {
        return Smartphone::factory()->create(['name' => $name, 'price' => $price] + $attributes);
    }

    public function test_the_closest_phones_in_stock_come_first()
    {
        $phone = $this->phone('Nebula 5 8GB/128GB', 500);
        $this->phone('Nebula 5 8GB/256GB', 510); // a variant of the same model
        $this->phone('Sold Out', 500, ['quantity' => 0]);
        $this->phone('Far', 1500);
        $this->phone('Other System', 500, ['operating_system' => 'iOS']);
        // compared by the price a customer pays now
        $this->phone('On Sale', 900, ['sale_price' => 520]);
        $this->phone('Same Brand', 520, ['brand_id' => $phone->brand_id]);

        $this->assertSame(['Same Brand', 'On Sale', 'Other System', 'Far'], $phone->similar()->pluck('name')->all());
        $this->get(route('details', $phone))->assertOk()->assertSeeInOrder(['Similar phones', 'Same Brand', 'On Sale']);
    }

    public function test_missing_specs_are_fine_and_a_lone_phone_has_no_section()
    {
        $phone = $this->phone('Bare', 0, ['brand_id' => null, 'operating_system' => null, 'display_size' => null]);
        $this->get(route('details', $phone))->assertOk()->assertDontSee('Similar phones');

        $this->phone('Another', 300);
        $this->get(route('details', $phone))->assertOk()->assertSee('Similar phones');
    }
}
