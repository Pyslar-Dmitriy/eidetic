<?php

namespace Database\Factories;

use App\Modules\Auth\Models\User;
use App\Modules\Vault\Models\Tag;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tag>
 */
class TagFactory extends Factory
{
    protected $model = Tag::class;

    public function definition(): array
    {
        $name = $this->faker->unique()->word();

        return [
            'name'          => $name,
            'name_original' => $name,
            'slug'          => Str::slug($name),
            'user_id'       => User::factory(),
        ];
    }
}