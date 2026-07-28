<?php

use App\Models\User;

it('renders a skip-to-content link targeting the main landmark', function () {
    $staff = User::factory()->create();

    $this->actingAs($staff)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Skip to content')
        ->assertSee('href="#main-content"', false)
        ->assertSee('id="main-content"', false)
        ->assertSee('role="main"', false);
});
