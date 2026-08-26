<?php

use App\Livewire\CheckInReport;
use App\Models\CheckIn;
use App\Models\Server;
use App\Models\User;
use Livewire\Livewire;

it('shows reporting servers with the facts from their latest check-in', function () {
    $staff = User::factory()->create(['is_staff' => true]);
    $server = Server::factory()->create(['name' => 'web1.example.ac.uk', 'last_checkin_at' => now()->subHours(2)]);

    CheckIn::factory()->for($server)->create([
        'created_at' => now()->subDays(2),
        'payload' => ['packages' => ['manager' => 'apt', 'pending_count' => 9876, 'pending_security_count' => 42]],
    ]);
    CheckIn::factory()->for($server)->create([
        'created_at' => now()->subHours(2),
        'payload' => [
            'services' => ['ssh.service', 'cron.service'],
            'containers' => [['name' => 'app', 'image' => 'example-app']],
            'packages' => ['manager' => 'apt', 'updated_today' => [['name' => 'bash', 'version' => '5.2']], 'pending_count' => 4321, 'pending_security_count' => 87],
        ],
    ]);

    // A second server with its own pair, proving each row shows the latest
    // check-in for that server rather than the globally newest one.
    $otherServer = Server::factory()->create(['name' => 'db1.example.ac.uk', 'last_checkin_at' => now()->subHours(1)]);
    CheckIn::factory()->for($otherServer)->create([
        'created_at' => now()->subDays(3),
        'payload' => ['packages' => ['manager' => 'apt', 'pending_count' => 5555, 'pending_security_count' => 0]],
    ]);
    CheckIn::factory()->for($otherServer)->create([
        'created_at' => now()->subHours(1),
        'payload' => ['packages' => ['manager' => 'apt', 'pending_count' => 6789, 'pending_security_count' => 0]],
    ]);

    $this->actingAs($staff)
        ->get(route('check-ins'))
        ->assertOk()
        ->assertSeeText('web1.example.ac.uk')
        ->assertSeeText('4321')
        ->assertSeeText('87')
        ->assertSeeText('db1.example.ac.uk')
        ->assertSeeText('6789')
        // Security-pending servers sort to the top: web1 (87) before db1 (0).
        ->assertSeeTextInOrder(['web1.example.ac.uk', 'db1.example.ac.uk'])
        ->assertDontSeeText('9876')
        ->assertDontSeeText('5555');
});

it('lists a server as gone quiet when it has not checked in for the threshold', function () {
    $staff = User::factory()->create(['is_staff' => true]);
    $quietServer = Server::factory()->create(['name' => 'forgotten.example.ac.uk', 'last_checkin_at' => now()->subDays(45)]);
    CheckIn::factory()->for($quietServer)->create(['created_at' => now()->subDays(45)]);

    $this->actingAs($staff)
        ->get(route('check-ins'))
        ->assertOk()
        ->assertSeeText('Gone quiet')
        ->assertSeeText('forgotten.example.ac.uk');
});

it('paginates the reporting servers fifty at a time', function () {
    $staff = User::factory()->create(['is_staff' => true]);

    foreach (range(1, 51) as $i) {
        $server = Server::factory()->create([
            'name' => sprintf('node-%03d.example.ac.uk', $i),
            'last_checkin_at' => now()->subHours(2),
        ]);
        CheckIn::factory()->for($server)->create([
            'created_at' => now()->subHours(2),
            'payload' => ['packages' => ['manager' => 'apt', 'pending_count' => 0, 'pending_security_count' => 0]],
        ]);
    }

    Livewire::actingAs($staff)
        ->test(CheckInReport::class)
        ->assertSee('node-001.example.ac.uk')
        ->assertDontSee('node-051.example.ac.uk')
        ->call('nextPage')
        ->assertSee('node-051.example.ac.uk')
        ->assertDontSee('node-001.example.ac.uk');
});

it('lets the user change how many reporting servers are shown per page', function () {
    $staff = User::factory()->create(['is_staff' => true]);

    foreach (range(1, 30) as $i) {
        $server = Server::factory()->create([
            'name' => sprintf('node-%03d.example.ac.uk', $i),
            'last_checkin_at' => now()->subHours(2),
        ]);
        CheckIn::factory()->for($server)->create([
            'created_at' => now()->subHours(2),
            'payload' => ['packages' => ['manager' => 'apt', 'pending_count' => 0, 'pending_security_count' => 0]],
        ]);
    }

    Livewire::actingAs($staff)
        ->test(CheckInReport::class)
        ->set('perPage', '25')
        ->assertSee('node-025.example.ac.uk')
        ->assertDontSee('node-026.example.ac.uk')
        ->set('perPage', 'all')
        ->assertSee('node-026.example.ac.uk')
        ->assertSee('node-030.example.ac.uk');
});

it('refuses non-staff users with a 403', function () {
    $student = User::factory()->create(['is_staff' => false]);

    $this->actingAs($student)
        ->get(route('check-ins'))
        ->assertForbidden();
});
