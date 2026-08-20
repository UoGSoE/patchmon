<?php

use Illuminate\Console\Scheduling\Schedule;

it('schedules patchmon:evaluate to run once daily at 08:40', function () {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event) => str_contains($event->command ?? '', 'patchmon:evaluate'));

    expect($events)->toHaveCount(1)
        ->and($events->first()->expression)->toBe('40 8 * * *');
});

it('does not schedule patchmon:sync-netbox', function () {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event) => str_contains($event->command ?? '', 'patchmon:sync-netbox'));

    expect($events)->toHaveCount(0);
});

it('schedules patchmon:prune-check-ins to run once daily at 08:05', function () {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event) => str_contains($event->command ?? '', 'patchmon:prune-check-ins'));

    expect($events)->toHaveCount(1)
        ->and($events->first()->expression)->toBe('5 8 * * *');
});

it('schedules patchmon:alert-unassigned to run weekly on Monday at 08:00', function () {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event) => str_contains($event->command ?? '', 'patchmon:alert-unassigned'));

    expect($events)->toHaveCount(1)
        ->and($events->first()->expression)->toBe('0 8 * * 1');
});

it('schedules patchmon:snapshot to run once daily at 08:50', function () {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event) => str_contains($event->command ?? '', 'patchmon:snapshot'));

    expect($events)->toHaveCount(1)
        ->and($events->first()->expression)->toBe('50 8 * * *');
});

it('schedules patchmon:weekly-overview to run weekly on Monday at 08:00', function () {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event) => str_contains($event->command ?? '', 'patchmon:weekly-overview'));

    expect($events)->toHaveCount(1)
        ->and($events->first()->expression)->toBe('0 8 * * 1');
});
