<?php

namespace Database\Factories;

use App\Models\CheckIn;
use App\Models\Server;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CheckIn>
 */
class CheckInFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $collectedAt = now()->subMinutes($this->faker->numberBetween(1, 60));

        return [
            'server_id' => Server::factory(),
            'collected_at' => $collectedAt,
            'payload' => [
                'fqdn' => $this->faker->domainWord().'.example.ac.uk',
                'os_type' => 'linux',
                'collected_at' => $collectedAt->toIso8601String(),
                'os' => ['pretty_name' => 'Debian GNU/Linux 12 (bookworm)', 'kernel' => '6.1.0-18-amd64'],
                'services' => ['ssh.service', 'cron.service', 'systemd-journald.service'],
                'processes' => ['sshd', 'cron', 'systemd'],
                'containers' => [],
                'packages' => [
                    'manager' => 'apt',
                    'updated_today' => [],
                    'pending_count' => $this->faker->numberBetween(0, 40),
                    'pending_security_count' => $this->faker->numberBetween(0, 5),
                    'lists_age_seconds' => $this->faker->numberBetween(600, 86400),
                ],
            ],
        ];
    }
}
