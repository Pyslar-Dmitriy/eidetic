<?php

namespace Database\Factories;

use App\Modules\Auth\Models\User;
use App\Modules\Vault\Enums\AnalysisStatus;
use App\Modules\Vault\Enums\SourceType;
use App\Modules\Vault\Models\SavedItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SavedItem>
 */
class SavedItemFactory extends Factory
{
    protected $model = SavedItem::class;

    public function definition(): array
    {
        return [
            'user_id'         => User::factory(),
            'source_type'     => SourceType::TEXT,
            'source_id'       => $this->faker->unique()->numberBetween(1, 1_000_000),
            'title'           => $this->faker->sentence(4),
            'analysis_status' => AnalysisStatus::PENDING,
            'index_status'    => 'pending',
        ];
    }

    public function done(): static
    {
        return $this->state(['analysis_status' => AnalysisStatus::DONE]);
    }

    public function indexed(): static
    {
        return $this->state(['index_status' => 'indexed']);
    }

    public function withEmbedding(array $embedding = null): static
    {
        return $this->state(['embedding' => $embedding ?? array_fill(0, 3072, 0.1)]);
    }
}