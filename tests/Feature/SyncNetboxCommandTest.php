<?php

use App\Jobs\SyncNetboxServers;
use Illuminate\Support\Facades\Bus;

it('declines to run while the netbox work is parked', function () {
    Bus::fake();

    $this->artisan('patchmon:sync-netbox')
        ->expectsOutput('Disabled until the NetBox work is revisited.')
        ->assertSuccessful();

    Bus::assertNotDispatched(SyncNetboxServers::class);
});

it('dispatches the netbox sync job when re-enabled', function () {
    Bus::fake();
    config(['patchmon.netbox.enabled' => true]);

    $this->artisan('patchmon:sync-netbox')->assertSuccessful();

    Bus::assertDispatched(SyncNetboxServers::class);
});
