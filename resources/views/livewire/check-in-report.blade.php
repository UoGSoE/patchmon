<div class="max-w-7xl">
    <flux:heading size="xl" level="1">Check-ins</flux:heading>
    <flux:text class="mt-2">What the servers themselves reported at their last daily check-in. Servers needing security updates come to the top.</flux:text>

    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-700">
            <div class="flex h-8 items-center">
                <flux:text class="font-medium">Reporting</flux:text>
            </div>
            <flux:heading size="xl" class="mt-1 tabular-nums">{{ $reportingServers->total() }}</flux:heading>
        </div>
        <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-700">
            <div class="flex h-8 items-center">
                <flux:text class="font-medium">Gone quiet ({{ \App\Livewire\CheckInReport::GONE_QUIET_DAYS }}+ days)</flux:text>
            </div>
            <flux:heading size="xl" class="mt-1 tabular-nums text-amber-600 dark:text-amber-400">{{ $quietServers->count() }}</flux:heading>
        </div>
        <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-700">
            <div class="flex h-8 items-center">
                <flux:text class="font-medium">Never checked in</flux:text>
            </div>
            <flux:heading size="xl" class="mt-1 tabular-nums">{{ $neverCheckedInCount }}</flux:heading>
        </div>
    </div>

    @if ($quietServers->isNotEmpty())
        <div class="h-8"></div>

        <flux:heading size="lg" level="2">Gone quiet</flux:heading>
        <flux:text class="mt-2">No check-in for {{ \App\Livewire\CheckInReport::GONE_QUIET_DAYS }} days or more. Probably decommissioned, possibly a broken agent - worth a human look either way.</flux:text>

        <flux:table class="mt-4">
            <flux:table.columns>
                <flux:table.column>Server</flux:table.column>
                <flux:table.column class="max-md:hidden">Team</flux:table.column>
                <flux:table.column>Last heard from</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($quietServers as $server)
                    <flux:table.row wire:key="quiet-{{ $server->id }}">
                        <flux:table.cell>
                            <flux:link :href="route('servers.show', $server)" wire:navigate>{{ $server->name }}</flux:link>
                        </flux:table.cell>
                        <flux:table.cell class="max-md:hidden">{{ $server->team?->name ?? 'Unassigned' }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge color="amber" size="sm" inset="top bottom">{{ $server->last_checkin_at->diffForHumans() }}</flux:badge>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    @endif

    <div class="h-8"></div>

    <div class="flex items-center justify-between gap-4">
        <flux:heading size="lg" level="2">Reporting servers</flux:heading>
        <flux:select wire:model.live="perPage" aria-label="Results per page" size="sm" class="w-fit">
            <flux:select.option value="25">25 per page</flux:select.option>
            <flux:select.option value="50">50 per page</flux:select.option>
            <flux:select.option value="100">100 per page</flux:select.option>
            <flux:select.option value="all">Show all</flux:select.option>
        </flux:select>
    </div>

    <flux:table :paginate="$reportingServers" class="mt-4">
        <flux:table.columns>
            <flux:table.column>Server</flux:table.column>
            <flux:table.column class="max-md:hidden">Team</flux:table.column>
            <flux:table.column>Last check-in</flux:table.column>
            <flux:table.column align="end">Security updates</flux:table.column>
            <flux:table.column align="end" class="max-md:hidden">Updates pending</flux:table.column>
            <flux:table.column align="end" class="max-md:hidden">Updated today</flux:table.column>
            <flux:table.column align="end" class="max-xl:hidden">Services</flux:table.column>
            <flux:table.column align="end" class="max-xl:hidden">Containers</flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($reportingServers as $server)
                <flux:table.row wire:key="reporting-{{ $server->id }}">
                    <flux:table.cell>
                        <flux:link :href="route('servers.show', $server)" wire:navigate>{{ $server->name }}</flux:link>
                    </flux:table.cell>
                    <flux:table.cell class="max-md:hidden">{{ $server->team?->name ?? 'Unassigned' }}</flux:table.cell>
                    <flux:table.cell>{{ $server->last_checkin_at->diffForHumans() }}</flux:table.cell>
                    <flux:table.cell align="end">
                        @if ($server->latestCheckIn->pendingSecurityCount() > 0)
                            <flux:badge color="red" size="sm" inset="top bottom">{{ $server->latestCheckIn->pendingSecurityCount() }}</flux:badge>
                        @else
                            <span class="text-zinc-400">0</span>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell align="end" class="max-md:hidden">{{ $server->latestCheckIn->pendingCount() }}</flux:table.cell>
                    <flux:table.cell align="end" class="max-md:hidden">{{ $server->latestCheckIn->updatedTodayCount() }}</flux:table.cell>
                    <flux:table.cell align="end" class="max-xl:hidden">{{ $server->latestCheckIn->serviceCount() }}</flux:table.cell>
                    <flux:table.cell align="end" class="max-xl:hidden">{{ $server->latestCheckIn->containerCount() }}</flux:table.cell>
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
