<?php

namespace App\Models;

use Database\Factories\CheckInFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CheckIn extends Model
{
    /** @use HasFactory<CheckInFactory> */
    use HasFactory;

    protected $fillable = [
        'server_id',
        'collected_at',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'collected_at' => 'datetime',
            'payload' => 'array',
        ];
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function pendingCount(): int
    {
        return (int) data_get($this->payload, 'packages.pending_count', 0);
    }

    public function pendingSecurityCount(): int
    {
        return (int) data_get($this->payload, 'packages.pending_security_count', 0);
    }

    public function updatedTodayCount(): int
    {
        return count(data_get($this->payload, 'packages.updated_today', []));
    }

    public function serviceCount(): int
    {
        return count(data_get($this->payload, 'services', []));
    }

    public function containerCount(): int
    {
        return count(data_get($this->payload, 'containers', []));
    }
}
