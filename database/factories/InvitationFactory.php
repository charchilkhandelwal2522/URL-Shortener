<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Invitation>
 */
class InvitationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invited_by' => User::factory(),
            'company_id' => Company::factory(),
            'email' => fake()->unique()->safeEmail(),
            'role' => fake()->randomElement(Role::values()),
            'token' => Str::uuid()->toString(),
            'accepted_at' => null,
        ];
    }
}
