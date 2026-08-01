<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\DocumentType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => Str::upper(fake()->unique()->bothify('???-2026-######')),
            'applicant_id' => User::factory()->pemohon(),
            'document_type_id' => DocumentType::factory(),
            'title' => 'Permohonan '.fake()->words(3, true),
            'description' => fake()->paragraph(),
            'status' => ApplicationStatus::Draft,
            'current_revision' => 0,
        ];
    }

    public function submitted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ApplicationStatus::Submitted,
            'submitted_at' => now(),
        ]);
    }

    public function underReview(User $reviewer): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ApplicationStatus::UnderReview,
            'submitted_at' => now()->subDay(),
            'reviewer_id' => $reviewer->id,
            'claimed_at' => now(),
        ]);
    }

    public function revisionRequested(User $reviewer): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ApplicationStatus::RevisionRequested,
            'submitted_at' => now()->subDays(2),
            'reviewer_id' => $reviewer->id,
            'claimed_at' => now()->subDay(),
            'current_revision' => 1,
        ]);
    }

    public function approved(User $reviewer): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ApplicationStatus::Approved,
            'submitted_at' => now()->subDays(3),
            'reviewer_id' => $reviewer->id,
            'claimed_at' => now()->subDays(2),
            'decided_at' => now(),
        ]);
    }

    public function rejected(User $reviewer): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ApplicationStatus::Rejected,
            'submitted_at' => now()->subDays(3),
            'reviewer_id' => $reviewer->id,
            'claimed_at' => now()->subDays(2),
            'decided_at' => now(),
        ]);
    }
}
