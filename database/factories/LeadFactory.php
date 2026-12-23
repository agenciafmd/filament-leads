<?php

declare(strict_types=1);

namespace Agenciafmd\Leads\Database\Factories;

use Agenciafmd\Leads\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;
use Override;

/**
 * @extends Factory<Lead>
 */
final class LeadFactory extends Factory
{
    #[Override]
    protected $model = Lead::class;

    public function definition(): array
    {
        $fields = [
            'empreendimento' => fake()->words(3, true),
            'politica_de_privacidade' => 'Sim',
            'utm_source' => fake()->randomElement(['google', 'facebook', 'instagram']),
            'utm_medium' => fake()->randomElement(['cpc', 'social', 'email']),
            'utm_campaign' => fake()->slug(3),
            'utm_content' => fake()->slug(4),
        ];

        $createdAt = fake()->dateTimeBetween(now()->subYear(), now());

        return [
            'is_active' => fake()->boolean(),
            'source' => fake()->word(),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'description' => fake()->paragraph(),
            'fields' => $fields,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ];
    }
}
