<?php

namespace App\Livewire;

use App\Models\Server;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class CheckInReport extends Component
{
    use WithPagination;

    /**
     * A server this long without a check-in has "gone quiet" - probably
     * decommissioned, possibly a broken agent. Either way a human should look.
     */
    public const GONE_QUIET_DAYS = 30;

    #[Url(as: 'per')]
    public $perPage = '50';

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
            'reportingServers' => $this->paginateForListing($this->mostInNeedFirst($reportingServers)),
            'quietServers' => $quietServers->sortBy('last_checkin_at')->values(),
            'neverCheckedInCount' => Server::query()->whereNull('last_checkin_at')->count(),
        ]);
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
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

    /**
     * The reporting list is sorted in PHP (see mostInNeedFirst), so we build
     * the paginator by hand rather than paginating the query.
     *
     * @param  Collection<int, Server>  $servers
     * @return LengthAwarePaginator<int, Server>
     */
    private function paginateForListing(Collection $servers): LengthAwarePaginator
    {
        $perPage = $this->perPage === 'all' ? 10000 : (int) $this->perPage;
        $page = Paginator::resolveCurrentPage();

        return new LengthAwarePaginator(
            $servers->forPage($page, $perPage)->values(),
            $servers->count(),
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath()],
        );
    }
}
