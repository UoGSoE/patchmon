<?php

use App\Jobs\RecordCheckIn;
use App\Models\CheckIn;
use App\Models\Server;
use Illuminate\Support\Facades\Queue;

it('queues a check-in job when a server posts to its token URL', function () {
    Queue::fake();

    $server = Server::factory()->create();

    $response = $this->postJson('/check-in/'.$server->patch_token, [
        'fqdn' => 'web1.example.ac.uk',
        'os_type' => 'linux',
        'collected_at' => now()->toIso8601String(),
        'os' => ['pretty_name' => 'Debian GNU/Linux 12 (bookworm)', 'kernel' => '6.12.34'],
        'services' => ['ssh.service', 'cron.service'],
        'processes' => ['sshd', 'cron'],
        'containers' => [['name' => 'app', 'image' => 'example-app']],
        'packages' => [
            'manager' => 'apt',
            'updated_today' => [['name' => 'bash:arm64', 'version' => '5.2.15-2+b10']],
            'pending_count' => 3,
            'pending_security_count' => 1,
            'lists_age_seconds' => 3600,
        ],
    ]);

    $response->assertOk();
    Queue::assertPushed(RecordCheckIn::class, fn (RecordCheckIn $queued) => $queued->serverId === $server->id
        && $queued->payload['packages']['pending_count'] === 3
        && $queued->payload['os']['kernel'] === '6.12.34'
        && $queued->payload['services'] === ['ssh.service', 'cron.service']);
});

it('stores the check-in and stamps last_checkin_at when the queued job runs, leaving patch state alone', function () {
    $server = Server::factory()->overdue()->alerting()->create();
    $lastPatchedBefore = $server->last_patched_at;
    $at = now()->subMinutes(5)->startOfSecond();
    $collectedAt = $at->copy()->subMinute();

    $payload = [
        'fqdn' => 'web1.example.ac.uk',
        'collected_at' => $collectedAt->toIso8601String(),
        'services' => ['ssh.service'],
        'packages' => ['manager' => 'apt', 'pending_count' => 3, 'pending_security_count' => 1],
    ];

    (new RecordCheckIn($server->id, $payload, $at))->handle();

    $server->refresh();

    expect($server->checkIns)->toHaveCount(1)
        ->and($server->checkIns->first()->payload)->toBe($payload)
        ->and($server->checkIns->first()->collected_at->equalTo($collectedAt))->toBeTrue()
        ->and($server->last_checkin_at->equalTo($at))->toBeTrue()
        ->and($server->last_patched_at->equalTo($lastPatchedBefore))->toBeTrue()
        ->and($server->alerting_since)->not->toBeNull()
        ->and($server->last_alerted_at)->not->toBeNull();
});

it('stores nothing when the server was deleted between dispatch and the worker running', function () {
    (new RecordCheckIn(999, ['services' => []], now()))->handle();

    expect(CheckIn::count())->toBe(0);
});

it('returns 404 and queues nothing when the token does not match any server', function () {
    Queue::fake();

    Server::factory()->create();

    $this->postJson('/check-in/00000000-0000-0000-0000-000000000000', ['services' => []])
        ->assertNotFound();

    Queue::assertNothingPushed();
});

it('rejects a malformed payload and queues nothing', function () {
    Queue::fake();

    $server = Server::factory()->create();

    $this->postJson('/check-in/'.$server->patch_token, [
        'services' => 'not-an-array',
        'collected_at' => 'not-a-date',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['services', 'collected_at']);

    Queue::assertNothingPushed();
    expect(CheckIn::count())->toBe(0);
});
