<?php

namespace Database\Factories;

use App\Models\StoredFile;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StoredFile>
 */
class StoredFileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'user_id' => User::factory(),
            'disk' => 'local',
            'path' => 'tenants/1/files/example.txt',
            'name' => 'example.txt',
            'mime_type' => 'text/plain',
            'size' => 12,
        ];
    }
}
