<?php

namespace Database\Factories;

use App\Models\Smartphone;
use Illuminate\Database\Eloquent\Factories\Factory;

class ImageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'name' => 'Test image',
            'source' => 'images/no_img_available.jpg',
            'smartphone_id' => Smartphone::factory(),
        ];
    }
}
