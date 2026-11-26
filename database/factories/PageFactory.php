<?php

namespace Database\Factories;

use App\Models\Page;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'username' => Str::of(fake()->unique()->userName())
                ->lower()
                ->replaceMatches('/[^a-z0-9_-]/', '')
                ->limit(30, '')
                ->toString(),
            'bio' => fake()->sentence(8),
            'avatar_path' => null,
            'theme' => 'default',
            // A factory page stands for one that is already out there; the real
            // creation paths (registration, Nexo ID) leave it unpublished.
            'published_at' => now(),
        ];
    }

    /**
     * A page that was never published (or was hidden by its owner).
     */
    public function unpublished(): static
    {
        return $this->state(fn (array $attributes) => [
            'published_at' => null,
        ]);
    }
}
