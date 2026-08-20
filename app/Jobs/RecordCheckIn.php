<?php

namespace App\Jobs;

use App\Models\Server;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;

class RecordCheckIn implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public int $serverId,
        public array $payload,
        public Carbon $at,
    ) {}

    public function handle(): void
    {
        $server = Server::find($this->serverId);

        if (! $server) {
            return;
        }

        $server->recordCheckIn($this->payload, $this->at);
    }
}
