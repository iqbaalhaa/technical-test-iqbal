<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ApplicationDocument>
 */
class ApplicationDocumentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->words(2, true).'.pdf';

        return [
            'application_id' => Application::factory(),
            'revision_no' => 0,
            'original_name' => $name,
            'path' => 'applications/'.fake()->uuid().'/'.Str::uuid().'.pdf',
            'mime_type' => 'application/pdf',
            'size' => fake()->numberBetween(50_000, 2_000_000),
            'checksum' => hash('sha256', $name),
            'uploaded_by' => User::factory()->pemohon(),
        ];
    }
}
