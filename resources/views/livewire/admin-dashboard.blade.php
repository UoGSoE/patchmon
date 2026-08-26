<div class="max-w-5xl">
    @if (auth()->user()->is_admin)
    <div class="grid gap-4 sm:grid-cols-3">
        <a href="{{ route('admin.teams.index') }}" wire:navigate class="h-full">
            <flux:card class="h-full hover:bg-zinc-50 dark:hover:bg-zinc-700">
                <flux:heading size="sm">Teams</flux:heading>
                <flux:text size="sm" class="mt-1">Create teams, manage membership, silence as a group.</flux:text>
            </flux:card>
        </a>

        <a href="{{ route('admin.users.index') }}" wire:navigate class="h-full">
            <flux:card class="h-full hover:bg-zinc-50 dark:hover:bg-zinc-700">
                <flux:heading size="sm">Users</flux:heading>
                <flux:text size="sm" class="mt-1">Edit, promote and remove user accounts.</flux:text>
            </flux:card>
        </a>

        <a href="{{ route('admin.api-tokens.index') }}" wire:navigate class="h-full">
            <flux:card class="h-full hover:bg-zinc-50 dark:hover:bg-zinc-700">
                <flux:heading size="sm">API tokens</flux:heading>
                <flux:text size="sm" class="mt-1">Audit and revoke API tokens across every user.</flux:text>
            </flux:card>
        </a>
    </div>

    <flux:separator variant="subtle" class="my-8" />
    @endif

    <flux:heading size="xl" level="1">Patching overview</flux:heading>
    <flux:text class="mt-2">A quick read on where the estate is.</flux:text>

    <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-700">
            <div class="flex h-8 items-center">
                <flux:text class="font-medium">Total servers</flux:text>
            </div>
            <flux:heading size="xl" class="mt-1 tabular-nums">{{ $totalCount }}</flux:heading>
        </div>

        <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-700">
            <div class="flex h-8 items-center">
                <flux:text class="font-medium">Overdue</flux:text>
            </div>
            <flux:heading size="xl" class="mt-1 tabular-nums text-red-600 dark:text-red-400">{{ $overdueCount }}</flux:heading>
            @if ($overdueCount > 0)
                <div class="mt-2 flex flex-wrap justify-between gap-x-2 text-xs text-zinc-500 tabular-nums dark:text-zinc-400">
                    <span><span class="font-medium">1-7d:</span> {{ $overdueSeverityBands['mild'] }}</span>
                    <span><span class="font-medium">8-30d:</span> {{ $overdueSeverityBands['moderate'] }}</span>
                    <span><span class="font-medium">30+d:</span> {{ $overdueSeverityBands['severe'] }}</span>
                </div>
            @endif
        </div>

        <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-700">
            <div class="flex h-8 items-center">
                <flux:text class="font-medium">Silenced</flux:text>
            </div>
            <flux:heading size="xl" class="mt-1 tabular-nums text-amber-600 dark:text-amber-400">{{ $silencedCount }}</flux:heading>
        </div>

        <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-700">
            <div class="flex h-8 items-center">
                <flux:text class="font-medium">Patched in 30 days</flux:text>
            </div>
            <flux:heading size="xl" class="mt-1 tabular-nums text-green-600 dark:text-green-400">{{ $patchedRecentlyCount }}</flux:heading>
        </div>

        <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-700">
            <div class="flex h-8 items-center gap-1">
                <flux:text class="font-medium">Never checked in</flux:text>
                <flux:tooltip toggleable>
                    <flux:button icon="information-circle" size="sm" variant="ghost" aria-label="About never checked in" />
                    <flux:tooltip.content class="max-w-[20rem] space-y-2">
                        <p>Servers that exist in Patchmon but have never reported being patched — including ones still being set up and not yet assigned to a team.</p>
                        <p>This can be higher than the "Never" slice of the freshness chart below, which only counts servers already assigned to a team.</p>
                    </flux:tooltip.content>
                </flux:tooltip>
            </div>
            <flux:heading size="xl" class="mt-1 tabular-nums">{{ $neverCheckedInCount }}</flux:heading>
        </div>
    </div>

    <div class="h-8"></div>

    <div>
        <flux:heading size="lg" level="2">Overdue servers</flux:heading>

        @if ($overdueServers->isEmpty())
            <flux:callout icon="check-circle" color="green" class="mt-4" text="Nothing overdue. Everything's been patched within its window." />
        @else
            <flux:table class="mt-4">
                <flux:table.columns>
                    <flux:table.column>Server</flux:table.column>
                    <flux:table.column class="max-md:hidden">Team</flux:table.column>
                    <flux:table.column>Overdue</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($overdueServers as $server)
                        <flux:table.row wire:key="overdue-{{ $server->id }}">
                            <flux:table.cell>
                                <flux:link :href="route('servers.show', $server)" wire:navigate>{{ $server->name }}</flux:link>
                            </flux:table.cell>
                            <flux:table.cell class="max-md:hidden">{{ $server->team->name }}</flux:table.cell>
                            <flux:table.cell>
                                @if ($server->alerting_since)
                                    Alerting since {{ $server->alerting_since->format('j M Y') }}
                                @else
                                    {{ $server->daysOverdue() }} {{ \Illuminate\Support\Str::plural('day', $server->daysOverdue()) }} overdue
                                @endif
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @endif
    </div>

    @if ($teamRows->isNotEmpty())
        <div class="h-8"></div>

        <div>
            <div class="flex items-center justify-between">
                <flux:heading size="lg" level="2">By team</flux:heading>
                <flux:radio.group wire:model.live="mode" variant="segmented" size="sm">
                    <flux:radio value="percent" label="Percent" />
                    <flux:radio value="absolute" label="Absolute" />
                </flux:radio.group>
            </div>

            <flux:table class="mt-4">
                <flux:table.columns>
                    <flux:table.column>Team</flux:table.column>
                    <flux:table.column align="end">Overdue</flux:table.column>
                    <flux:table.column align="end" class="max-md:hidden">Silenced</flux:table.column>
                    <flux:table.column align="end" class="max-md:hidden">Patched 30d</flux:table.column>
                    <flux:table.column align="end">Total</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($teamRows as $row)
                        <flux:table.row wire:key="team-row-{{ $row['team']->id }}">
                            <flux:table.cell>{{ $row['team']->name }}</flux:table.cell>
                            @foreach (['overdue', 'silenced', 'patched_30d'] as $column)
                                <flux:table.cell align="end" :class="$column === 'overdue' ? '' : 'max-md:hidden'">
                                    @if ($row["{$column}_is_worst"])
                                        <flux:badge color="amber" size="sm" inset="top bottom">
                                            @if ($mode === 'percent')
                                                {{ $row["{$column}_pct"] }}%
                                            @else
                                                {{ $row[$column] }}
                                            @endif
                                        </flux:badge>
                                    @else
                                        @if ($mode === 'percent')
                                            {{ $row["{$column}_pct"] }}%
                                        @else
                                            {{ $row[$column] }}
                                        @endif
                                    @endif
                                </flux:table.cell>
                            @endforeach
                            <flux:table.cell align="end">{{ $row['total'] }}</flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </div>
    @endif

    @if ($totalCount > 0)
        <div class="h-8"></div>

        <div>
            <flux:heading size="lg" level="2">Estate freshness</flux:heading>
            <flux:text class="mt-2">When every server was last patched.</flux:text>

            <div class="mt-4 flex h-6 w-full overflow-hidden rounded-lg" role="img"
                 aria-label="Last patched: {{ collect($postureSegments)->map(fn ($segment) => $segment['label'].': '.$postureBuckets[$segment['key']])->implode(', ') }}">
                @foreach ($postureSegments as $segment)
                    @if ($postureBuckets[$segment['key']] > 0)
                        <div class="{{ $segment['colour'] }}"
                             style="width: {{ $postureBuckets[$segment['key']] / $totalCount * 100 }}%"
                             title="{{ $segment['label'] }}: {{ $postureBuckets[$segment['key']] }}"></div>
                    @endif
                @endforeach
            </div>

            <div class="mt-4 flex flex-col sm:flex-row flex-grow justify-end">
                @foreach ($postureSegments as $segment)
                    <div class="flex items-center gap-2 flex-1">
                        <span class="inline-block size-3 rounded-full {{ $segment['colour'] }}"></span>
                        <div>
                            <flux:text size="sm">{{ $segment['label'] }}</flux:text>
                            <flux:heading size="lg" class="tabular-nums">{{ $postureBuckets[$segment['key']] }}</flux:heading>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="h-8"></div>

    <flux:card>
        <div class="flex items-center justify-between">
            <flux:heading size="lg" level="2">Overdue trend</flux:heading>
            <flux:radio.group wire:model.live="trendRange" variant="segmented" size="sm">
                <flux:radio value="year" label="Year" />
                <flux:radio value="6months" label="6 months" />
                <flux:radio value="quarter" label="Quarter" />
                <flux:radio value="month" label="Month" />
            </flux:radio.group>
        </div>
        <flux:text class="mt-2">The percentage of the monitored estate overdue, over time.</flux:text>

        @if (count($trendSeries) >= 2)
            <flux:chart :value="$trendSeries" class="mt-4 aspect-[3/1]">
                <flux:chart.svg>
                    <flux:chart.area field="overdue_pct" class="text-sky-200/50 dark:text-sky-400/20" curve="none" />
                    <flux:chart.line field="overdue_pct" class="text-sky-500" curve="none" />
                    <flux:chart.point field="overdue_pct" class="text-sky-500" />
                    <flux:chart.axis axis="x" field="date">
                        <flux:chart.axis.tick />
                        <flux:chart.axis.line />
                    </flux:chart.axis>
                    <flux:chart.axis axis="y" tick-start="0" :format="['style' => 'percent', 'maximumFractionDigits' => 0]">
                        <flux:chart.axis.grid />
                        <flux:chart.axis.tick />
                    </flux:chart.axis>
                    <flux:chart.cursor />
                </flux:chart.svg>
                <flux:chart.tooltip>
                    <flux:chart.tooltip.heading field="date" />
                    <flux:chart.tooltip.value field="overdue_pct" label="Overdue" :format="['style' => 'percent', 'maximumFractionDigits' => 1]" />
                </flux:chart.tooltip>
            </flux:chart>
        @else
            <flux:text class="mt-4">Not enough history yet — the trend appears once a few daily snapshots have been collected.</flux:text>
        @endif
    </flux:card>

    <div class="h-8"></div>

    <flux:card variant="soft">
        <flux:heading size="lg" level="2">Overdue: now vs the past</flux:heading>
        <flux:text class="mt-2">Today's overdue percentage next to a month, quarter and year ago.</flux:text>

        @if (count($comparisonBars) > 0)
            <flux:chart :value="$comparisonBars" class="mt-4 aspect-[3/1]">
                <flux:chart.svg>
                    <flux:chart.bar field="overdue_pct" class="text-sky-500" />
                    <flux:chart.axis axis="x" field="period">
                        <flux:chart.axis.tick />
                        <flux:chart.axis.line />
                    </flux:chart.axis>
                    {{-- No tick-start="0" on purpose: for bars the default "auto" anchors the domain at zero, whereas tick-start="0" leaves the floor at the lowest value and the bars overflow below it. --}}
                    <flux:chart.axis axis="y" :format="['style' => 'percent', 'maximumFractionDigits' => 0]">
                        <flux:chart.axis.grid />
                        <flux:chart.axis.tick />
                    </flux:chart.axis>
                    <flux:chart.cursor type="area" />
                </flux:chart.svg>
                <flux:chart.tooltip>
                    <flux:chart.tooltip.heading field="period" />
                    <flux:chart.tooltip.value field="overdue_pct" label="Overdue" :format="['style' => 'percent', 'maximumFractionDigits' => 1]" />
                </flux:chart.tooltip>
            </flux:chart>

            @if (count($comparisonMissing) > 0)
                <flux:text size="sm" class="mt-2">No baseline yet for: {{ implode(', ', $comparisonMissing) }}.</flux:text>
            @endif
        @else
            <flux:text class="mt-4">Not enough history yet — comparisons appear once daily snapshots have been collected.</flux:text>
        @endif
    </flux:card>
</div>
