<?php

namespace App\Livewire;

use App\Models\Server;
use Illuminate\Support\Collection;
use Livewire\Component;

class CheckInReport extends Component
{
    /**
     * A server this long without a check-in has "gone quiet" - probably
     * decommissioned, possibly a broken agent. Either way a human should look.
     */
    public const GONE_QUIET_DAYS = 30;

    public function render()
    {
        $servers = Server::query()
            ->whereNotNull('last_checkin_at')
            ->with(['team', 'latestCheckIn'])
            ->get();

        [$quietServers, $reportingServers] = $servers->partition(
            fn (Server $server) => $server->last_checkin_at->lt(now()->subDays(self::GONE_QUIET_DAYS))
        );

        return view('livewire.check-in-report', [
            'reportingServers' => $this->mostInNeedFirst($reportingServers),
            'quietServers' => $quietServers->sortBy('last_checkin_at')->values(),
            'neverCheckedInCount' => Server::query()->whereNull('last_checkin_at')->count(),
        ]);
    }

    /**
     * Sorted in PHP, not the DB, per the project convention (null-ordering
     * varies across engines): most security updates pending first, then most
     * pending overall, then name.
     */
    private function mostInNeedFirst(Collection $servers): Collection
    {
        return $servers
            ->sort(function (Server $a, Server $b): int {
                $bySecurity = $b->latestCheckIn->pendingSecurityCount() <=> $a->latestCheckIn->pendingSecurityCount();
                $byPending = $b->latestCheckIn->pendingCount() <=> $a->latestCheckIn->pendingCount();

                return $bySecurity ?: $byPending ?: strcmp($a->name, $b->name);
            })
            ->values();
    }
}
