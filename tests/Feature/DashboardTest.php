<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get('/dashboard');
    $response->assertRedirect('/login');
});

test('authenticated staff users are redirected to staff dashboard', function () {
    $user = User::factory()->create(['role' => 'staff']);
    $this->actingAs($user);

    $response = $this->get('/dashboard');
    $response->assertRedirect(route('staff.dashboard'));
});

test('authenticated admin users are redirected to admin dashboard', function () {
    $user = User::factory()->create(['role' => 'admin']);
    $this->actingAs($user);

    $response = $this->get('/dashboard');
    $response->assertRedirect(route('admin.dashboard'));
});
