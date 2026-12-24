<?php

namespace Database\Factories;

use App\Models\WebPushSetting;
use App\WebPush\VapidKeyGenerator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WebPushSetting>
 */
class WebPushSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enabled' => false,
            'vapid_public_key' => null,
            'vapid_private_key' => null,
            'vapid_subject' => null,
        ];
    }

    /**
     * Indicate that Web Push is enabled with generated VAPID keys.
     */
    public function configured(): static
    {
        return $this->state(function (array $attributes): array {
            $keys = app(VapidKeyGenerator::class)->generate();

            return [
                'enabled' => true,
                'vapid_public_key' => $keys['publicKey'],
                'vapid_private_key' => $keys['privateKey'],
                'vapid_subject' => 'mailto:ops@example.com',
            ];
        });
    }
}
