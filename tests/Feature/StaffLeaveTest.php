<?php

use App\Models\User;
use Livewire\Volt\Volt;

test('staff can access staff dashboard', function () {
    $user = User::factory()->create(['role' => 'staff']);

    $this->actingAs($user)
        ->get(route('staff.dashboard'))
        ->assertStatus(200);
});

test('staff can submit leave request via Volt component', function () {
    $user = User::factory()->create(['role' => 'staff']);

    Volt::actingAs($user)
        ->test('staff.leaves')
        ->set('leave_type', 'Cuti Rehat')
        ->set('start_date', '2026-11-01')
        ->set('end_date', '2026-11-03')
        ->set('reason', 'Menghadiri urusan keluarga di kampung')
        ->call('submitLeave')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('leave_requests', [
        'user_id' => $user->id,
        'leave_type' => 'Cuti Rehat',
        'status' => 'pending',
        'total_days' => 3,
    ]);
});

test('staff can view sejarah cuti page with dark navy to teal green gradient header matching mohon cuti', function () {
    $user = User::factory()->create(['role' => 'staff']);

    $response = $this->actingAs($user)
        ->get(route('staff.leaves', ['activeTab' => 'history']));

    $response->assertStatus(200);

    // Header gradient background matching Mohon Cuti
    $response->assertSee('bg-gradient-to-r from-[#0d1b2a] via-[#0f2d4e] to-[#047857]', false);
    $response->assertSee('min-h-[130px] md:min-h-[145px]', false);
    $response->assertSee('rounded-2xl', false);

    // Header Title & Subtitle
    $response->assertSee('Sejarah Cuti');
    $response->assertSee('Rekod dan semak status permohonan cuti anda dengan mudah.');

    // Preserved table and controls
    $response->assertSee('Sejarah Permohonan Cuti');
    $response->assertSee('Mohon Cuti');
    $response->assertSee('Menunggu (Pending)');
    $response->assertSee('Diluluskan');
    $response->assertSee('Ditolak');

    // Strict no-emoji check
    $content = $response->getContent();
    $emojiPattern = '/[\x{1F300}-\x{1F9FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}\x{1F600}-\x{1F64F}\x{1F680}-\x{1F6FF}]/u';
    expect(preg_match($emojiPattern, $content))->toBe(0);
});
