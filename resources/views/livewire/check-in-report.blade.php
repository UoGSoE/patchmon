<div class="max-w-6xl">
    <flux:heading size="xl" level="1">Check-ins</flux:heading>
    <flux:text class="mt-2">What the servers themselves reported at their last daily check-in. Servers needing security updates come to the top.</flux:text>

    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-lg bg-zinc-100 p-4 dark:bg-zinc-900">
            <div class="flex h-8 items-center text-sm font-medium text-zinc-600 dark:text-zinc-400">Reporting</div>
            <div class="text-4xl font-bold text-zinc-900 dark:text-zinc-100">{{ $reportingServers->count() }}</div>
        </div>
        <div class="rounded-lg bg-amber-100 p-4 dark:bg-amber-950/60">
            <div class="flex h-8 items-center text-sm font-medium text-amber-800 dark:text-amber-300">Gone quiet ({{ \App\Livewire\CheckInReport::GONE_QUIET_DAYS }}+ days)</div>
            <div class="text-4xl font-bold text-amber-900 dark:text-amber-100">{{ $quietServers->count() }}</div>
        </div>
        <div class="rounded-lg bg-zinc-100 p-4 dark:bg-zinc-900">
            <div class="flex h-8 items-center text-sm font-medium text-zinc-600 dark:text-zinc-400">Never checked in</div>
            <div class="text-4xl font-bold text-zinc-900 dark:text-zinc-100">{{ $neverCheckedInCount }}</div>
        </div>
    </div>

    @if ($quietServers->isNotEmpty())
        <flux:heading size="lg" class="mt-8">Gone quiet</flux:heading>
        <flux:text size="sm" class="mt-1">No check-in for {{ \App\Livewire\CheckInReport::GONE_QUIET_DAYS }} days or more. Probably decommissioned, possibly a broken agent - worth a human look either way.</flux:text>

        <flux:table class="mt-4">
            <flux:table.columns>
                <flux:table.column>Server</flux:table.column>
                <flux:table.column>Team</flux:table.column>
                <flux:table.column>Last heard from</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($quietServers as $server)
                    <flux:table.row wire:key="quiet-{{ $server->id }}">
                        <flux:table.cell>
                            <flux:link :href="route('servers.show', $server)" wire:navigate>{{ $server->name }}</flux:link>
                        </flux:table.cell>
                        <flux:table.cell>{{ $server->team?->name ?? 'Unassigned' }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge color="amber" size="sm">{{ $server->last_checkin_at->diffForHumans() }}</flux:badge>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    @endif

    <flux:heading size="lg" class="mt-8">Reporting servers</flux:heading>

    <flux:table class="mt-4">
        <flux:table.columns>
            <flux:table.column>Server</flux:table.column>
            <flux:table.column>Team</flux:table.column>
            <flux:table.column>Last check-in</flux:table.column>
            <flux:table.column>Security updates pending</flux:table.column>
            <flux:table.column>Updates pending</flux:table.column>
            <flux:table.column>Updated today</flux:table.column>
            <flux:table.column>Services</flux:table.column>
            <flux:table.column>Containers</flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($reportingServers as $server)
                <flux:table.row wire:key="reporting-{{ $server->id }}">
                    <flux:table.cell>
                        <flux:link :href="route('servers.show', $server)" wire:navigate>{{ $server->name }}</flux:link>
                    </flux:table.cell>
                    <flux:table.cell>{{ $server->team?->name ?? 'Unassigned' }}</flux:table.cell>
                    <flux:table.cell>{{ $server->last_checkin_at->diffForHumans() }}</flux:table.cell>
                    <flux:table.cell>
                        @if ($server->latestCheckIn->pendingSecurityCount() > 0)
                            <flux:badge color="red" size="sm">{{ $server->latestCheckIn->pendingSecurityCount() }}</flux:badge>
                        @else
                            <flux:badge color="green" size="sm">0</flux:badge>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell>{{ $server->latestCheckIn->pendingCount() }}</flux:table.cell>
                    <flux:table.cell>{{ $server->latestCheckIn->updatedTodayCount() }}</flux:table.cell>
                    <flux:table.cell>{{ $server->latestCheckIn->serviceCount() }}</flux:table.cell>
                    <flux:table.cell>{{ $server->latestCheckIn->containerCount() }}</flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="8">
                        <flux:text>No server has checked in yet.</flux:text>
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</div>
