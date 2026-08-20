<?php

namespace App\Console\Commands;

use App\Models\CheckIn;
use App\Models\Server;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('patchmon:prune-check-ins')]
#[Description('Delete check-ins older than the retention window, always keeping the latest per server as its last known state.')]
class PruneCheckIns extends Command
{
    public function handle(): int
    {
        $cutoff = now()->subDays((int) config('patchmon.checkin_retention_days'));

        $latestIds = Server::query()->get()
            ->map(fn (Server $server) => $server->checkIns()->latest()->value('id'))
            ->filter();

        $deleted = CheckIn::query()
            ->where('created_at', '<', $cutoff)
            ->whereNotIn('id', $latestIds)
            ->delete();

        $this->info("Pruned {$deleted} check-in(s) older than {$cutoff->toDateString()}.");

        return self::SUCCESS;
    }
}
