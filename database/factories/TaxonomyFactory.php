<?php

namespace Database\Factories;

use App\Models\Taxonomy;
use App\Support\Slug;
use App\Support\TaxonomyNormalizer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Categories and tags share one definition, like they share one schema.
 *
 * @template TModel of Taxonomy
 *
 * @extends Factory<TModel>
 */
abstract class TaxonomyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return $this->named(fake()->unique()->words(2, true));
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /**
     * Keeps `normalized_name` and `slug` consistent with the given name.
     */
    public function withName(string $name): static
    {
        return $this->state($this->named($name));
    }

    /**
     * @return array<string, mixed>
     */
    private function named(string $name): array
    {
        return [
            'name' => $name,
            'normalized_name' => TaxonomyNormalizer::normalize($name),
            'slug' => Slug::unique($name, 'item'),
            'is_active' => true,
        ];
    }
}
