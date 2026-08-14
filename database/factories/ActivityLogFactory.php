<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
final class ActivityLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'action' => fake()->randomElement(ActivityAction::cases()),
            'subject_type' => null,
            'subject_id' => null,
            'properties' => null,
            'ip_address' => fake()->ipv4(),
        ];
    }

    public function action(ActivityAction $action): static
    {
        return $this->state(fn (array $attributes): array => ['action' => $action]);
    }

    public function forUser(int|User $user): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => $user instanceof User ? $user->id : $user,
        ]);
    }
}
