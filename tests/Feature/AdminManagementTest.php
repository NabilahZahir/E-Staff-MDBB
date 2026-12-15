<?php

use App\Models\LeaveRequest;
use App\Models\User;
use Livewire\Volt\Volt;

test('regular staff cannot access admin dashboard', function () {
    $staff = User::factory()->create(['role' => 'staff']);

    $this->actingAs($staff)
        ->get(route('admin.dashboard'))
        ->assertStatus(403);
});

test('admin can access admin dashboard', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertStatus(200);
});

test('admin can approve leave request and deduct balance', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $staff = User::factory()->create(['role' => 'staff', 'leave_balance' => 20]);

    $leave = LeaveRequest::create([
        'user_id' => $staff->id,
        'leave_type' => 'Cuti Rehat',
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-03',
        'total_days' => 3,
        'reason' => 'Urusan peribadi',
        'status' => 'pending',
    ]);

    Volt::actingAs($admin)
        ->test('admin.leaves-mcs')
        ->set('selectedType', 'leave')
        ->set('selectedItem', $leave)
        ->set('actionType', 'approve')
        ->set('admin_remarks', 'Diluluskan oleh Pentadbir')
        ->call('processAction');

    expect($leave->fresh()->status)->toBe('approved');
    expect($staff->fresh()->leave_balance)->toBe(17);
});
