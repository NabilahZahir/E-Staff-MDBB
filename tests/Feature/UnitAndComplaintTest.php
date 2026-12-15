<?php

use App\Models\Complaint;
use App\Models\Unit;
use App\Models\User;
use App\Notifications\NewComplaintNotification;
use App\Notifications\RequestStatusChangedNotification;
use Illuminate\Support\Facades\Notification;
use Livewire\Volt\Volt;

test('admin can create unit and designate ketua unit', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $ketua = User::factory()->create(['name' => 'Ketua Unit IT', 'role' => 'staff']);

    Volt::actingAs($admin)
        ->test('admin.units')
        ->set('name', 'Unit Rangkaian & IT')
        ->set('code', 'NET-IT')
        ->set('description', 'Urusan IT dan Rangkaian')
        ->set('head_of_unit_id', $ketua->id)
        ->call('saveUnit')
        ->assertHasNoErrors();

    $unit = Unit::where('code', 'NET-IT')->first();
    expect($unit)->not->toBeNull()
        ->and($unit->head_of_unit_id)->toBe($ketua->id);
});

test('staff submitting complaint triggers notification to ketua unit and admin can update status', function () {
    Notification::fake();

    $admin = User::factory()->create(['role' => 'admin']);
    $ketuaUnit = User::factory()->create(['name' => 'Ketua Unit Pentadbiran', 'role' => 'staff']);
    $unit = Unit::create([
        'name' => 'Unit Pentadbiran',
        'code' => 'ADM',
        'head_of_unit_id' => $ketuaUnit->id,
    ]);

    $staff = User::factory()->create(['role' => 'staff']);

    // Staff submits complaint
    Volt::actingAs($staff)
        ->test('staff.complaints')
        ->set('title', 'Penghawa dingin rosak di bilik 302')
        ->set('unit_id', $unit->id)
        ->set('category', 'Fasiliti')
        ->set('location', 'Bilik 302 Aras 3')
        ->set('priority', 'High')
        ->set('description', 'Penghawa dingin mengeluarkan bunyi bising dan tidak sejuk.')
        ->call('submitComplaint')
        ->assertHasNoErrors();

    $complaint = Complaint::where('title', 'Penghawa dingin rosak di bilik 302')->first();
    expect($complaint)->not->toBeNull()
        ->and($complaint->unit_id)->toBe($unit->id)
        ->and($complaint->status)->toBe('pending');

    // Verify Notification sent to Ketua Unit
    Notification::assertSentTo(
        [$ketuaUnit],
        NewComplaintNotification::class
    );

    // Admin updates complaint status
    Volt::actingAs($admin)
        ->test('admin.complaints')
        ->call('openResponseModal', $complaint->id)
        ->set('newStatus', 'resolved')
        ->set('adminRemarks', 'Unit juruteknik telah mengganti kipas blower.')
        ->call('updateStatus')
        ->assertHasNoErrors();

    expect($complaint->fresh()->status)->toBe('resolved');

    // Verify status update notification sent to staff
    Notification::assertSentTo(
        [$staff],
        RequestStatusChangedNotification::class
    );
});
