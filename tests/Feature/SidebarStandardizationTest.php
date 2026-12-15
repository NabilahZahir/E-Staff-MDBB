<?php

use App\Models\User;

test('all staff pages share the standardized sidebar with exact menu items and order', function (string $url, string $activeLabel) {
    $staff = User::factory()->create([
        'role' => 'staff',
        'name' => 'Abdul Rahman',
    ]);

    $response = $this->actingAs($staff)->get($url);

    $response->assertOk();

    // Shared sidebar items in exact order
    $response->assertSeeInOrder([
        'Sistem Pengurusan',
        'Cuti Staf',
        'Majlis Daerah Bandar Baharu',
        'Dashboard',
        'Mohon Cuti',
        'Sejarah Cuti',
        'Baki Cuti',
        'AI Assistant',
        'Tetapan',
        'Profil Saya',
        'Info & Pengumuman Rasmi',
        'Pengurusan Akaun',
        'Log Keluar',
    ]);

    // Excluded sidebar items
    $response->assertDontSee('<span>Kalendar Cuti</span>', false);
    $response->assertDontSee('<span>Bantuan / FAQ</span>', false);

    // Only the active item has the glowing blue pill border highlight
    $html = $response->getContent();
    expect(substr_count($html, 'border-blue-400/55'))->toBe(1);
    expect($html)->toContain($activeLabel);

    // Correct destination URLs present
    $response->assertSee(route('staff.dashboard'), false);
    $response->assertSee(route('settings.profile'), false);
    $response->assertSee(route('staff.leaves', ['activeTab' => 'apply']), false);
    $response->assertSee(route('staff.leaves', ['activeTab' => 'history']), false);
    $response->assertSee(route('staff.leaves', ['activeTab' => 'balance']), false);
    $response->assertSee(route('ai.assistant'), false);
    $response->assertSee(route('notifications.index'), false);
    $response->assertSee(route('settings.password'), false);
    $response->assertSee(route('logout'), false);
})->with([
    'dashboard' => ['/staff/dashboard', 'Dashboard'],
    'profil saya' => ['/settings/profile', 'Profil Saya'],
    'mohon cuti' => ['/staff/leaves?activeTab=apply', 'Mohon Cuti'],
    'sejarah cuti' => ['/staff/leaves?activeTab=history', 'Sejarah Cuti'],
    'baki cuti' => ['/staff/leaves?activeTab=balance', 'Baki Cuti'],
    'ai assistant' => ['/ai-assistant', 'AI Assistant'],
    'info dan pengumuman' => ['/notifications', 'Info &amp; Pengumuman Rasmi'],
    'pengurusan akaun' => ['/settings/password', 'Pengurusan Akaun'],
    'kemaskini maklumat profil' => ['/settings/account/profile', 'Pengurusan Akaun'],
    'tukar kata laluan' => ['/settings/account/password', 'Pengurusan Akaun'],
]);

test('logout button in standardized sidebar uses bold white text', function () {
    $staff = User::factory()->create(['role' => 'staff']);

    $response = $this->actingAs($staff)->get(route('staff.dashboard'));

    $response->assertOk()
        ->assertSee('font-bold text-white', false);
});

test('admin sidebar layout remains intact on admin pages', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk();
    $response->assertSee('Urus Staf');
    $response->assertSee('Permohonan Cuti');
});
