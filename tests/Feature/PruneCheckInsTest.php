<?php

use App\Models\CheckIn;
use App\Models\Server;

it('prunes check-ins past the retention window but always keeps the latest per server', function () {
    // Deliberately not the shipped default of 90, to prove the config is read.
    config(['patchmon.checkin_retention_days' => 30]);

    $activeServer = Server::factory()->create();
    $ancient = CheckIn::factory()->for($activeServer)->create(['created_at' => now()->subDays(40)]);
    $recent = CheckIn::factory()->for($activeServer)->create(['created_at' => now()->subDays(20)]);
    $latest = CheckIn::factory()->for($activeServer)->create(['created_at' => now()]);

    // Both check-ins are past the window; only the newer survives as the
    // server's last known state.
    $quietServer = Server::factory()->create();
    $olderQuiet = CheckIn::factory()->for($quietServer)->create(['created_at' => now()->subDays(120)]);
    $lastKnownState = CheckIn::factory()->for($quietServer)->create(['created_at' => now()->subDays(60)]);

    $this->artisan('patchmon:prune-check-ins')->assertSuccessful();

    expect(CheckIn::find($ancient->id))->toBeNull()
        ->and(CheckIn::find($olderQuiet->id))->toBeNull()
        ->and($activeServer->checkIns()->pluck('id')->all())->toBe([$recent->id, $latest->id])
        ->and($quietServer->checkIns()->pluck('id')->all())->toBe([$lastKnownState->id]);
});
