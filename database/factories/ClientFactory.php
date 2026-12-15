<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => null,
            'code' => 'CLT-'.fake()->unique()->numerify('######'),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'company' => fake()->optional(0.55)->company(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'notes' => fake()->optional(0.3)->sentence(),
            'image' => fake()->randomElement([
                'images/clients/camille-martin.svg',
                'images/clients/thomas-bernard.svg',
                'images/clients/lea-dubois.svg',
                'images/clients/hugo-moreau.svg',
                'images/clients/manon-lefevre.svg',
                'images/clients/nathan-roux.svg',
                'images/clients/chloe-fournier.svg',
                'images/clients/louis-girard.svg',
            ]),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    public function forUser(\App\Models\User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $user->id,
            'email' => $user->email,
            'first_name' => $user->nameParts()[0],
            'last_name' => $user->nameParts()[1],
        ]);
    }
}
