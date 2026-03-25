<?php

namespace Database\Factories;

use App\Modules\Auth\Models\User;
use App\Modules\Vault\Enums\ContentType;
use App\Modules\Vault\Enums\RenderMode;
use App\Modules\Vault\Models\Text;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Text>
 */
class TextFactory extends Factory
{
    protected $model = Text::class;

    public function definition(): array
    {
        return [
            'user_id'     => User::factory(),
            'content'     => $this->faker->paragraph(),
            'type'        => ContentType::PLAIN,
            'render_mode' => RenderMode::SAFE,
        ];
    }
}