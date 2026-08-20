<?php

namespace App\Http\Controllers;

use App\Jobs\RecordCheckIn;
use App\Models\Server;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CheckInController extends Controller
{
    /**
     * Receive a daily observed-state check-in from a server's agent script.
     * Reuses the per-server patch token; deliberately never touches
     * last_patched_at or the alerting columns.
     */
    public function __invoke(Request $request, string $token): Response
    {
        $server = Server::where('patch_token', $token)->firstOrFail();

        $validated = $request->validate([
            'fqdn' => ['nullable', 'string', 'max:255'],
            'os_type' => ['nullable', 'string', 'max:50'],
            'collected_at' => ['nullable', 'date'],
            'os' => ['nullable', 'array'],
            'services' => ['nullable', 'array'],
            'processes' => ['nullable', 'array'],
            'containers' => ['nullable', 'array'],
            'packages' => ['nullable', 'array'],
        ]);

        RecordCheckIn::dispatch($server->id, $validated, now());

        return response()->noContent(Response::HTTP_OK);
    }
}
