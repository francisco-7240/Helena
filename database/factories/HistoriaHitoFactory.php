<?php

namespace Database\Factories;

use App\Models\HistoriaHito;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HistoriaHito>
 */
class HistoriaHitoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'etiqueta' => (string) fake()->numberBetween(2015, 2026),
            'titulo' => fake()->sentence(3),
            'texto' => fake()->paragraph(),
            'imagen' => null,
            'orden' => fake()->numberBetween(1, 10),
            'activo' => true,
        ];
    }

    public function oculto(): static
    {
        return $this->state(['activo' => false]);
    }
}
