<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ReviewDecision;
use App\Models\Application;
use App\Models\ApplicationReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApplicationReview>
 */
class ApplicationReviewFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'application_id' => Application::factory(),
            'reviewer_id' => User::factory()->penilai(),
            'revision_no' => 0,
            'decision' => null,
            'note' => fake()->sentence(12),
        ];
    }

    public function decided(ReviewDecision $decision): static
    {
        return $this->state(fn (array $attributes): array => [
            'decision' => $decision,
        ]);
    }
}
