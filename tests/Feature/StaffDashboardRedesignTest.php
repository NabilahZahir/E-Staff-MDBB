<?php

use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use Livewire\Volt\Volt;

test('unauthenticated users are redirected when accessing staff dashboard', function () {
    $response = $this->get(route('staff.dashboard'));
    $response->assertRedirect('/login');
});

test('authenticated staff user can view final approved dashboard layout matching reference', function () {
    $user = User::factory()->create([
        'name' => 'Abdul Rahman',
        'role' => 'staff',
        'designation' => 'Pegawai Pentadbiran',
    ]);

    $response = $this->actingAs($user)->get(route('staff.dashboard'));

    $response->assertStatus(200);

    // Sidebar: Clean text-only identity & menu
    $response->assertSee('Sistem Pengurusan');
    $response->assertSee('Cuti Staf');
    $response->assertSee('Dashboard');
    $response->assertSee('Mohon Cuti');
    $response->assertSee('Sejarah Cuti');
    $response->assertSee('Baki Cuti');
    $response->assertSee('Profil Saya');
    $response->assertSee('Tetapan');
    $response->assertSee('Log Keluar');

    // Top Header
    $response->assertSee('Dashboard');
    $response->assertSee('Pegawai Pentadbiran');
    $response->assertSee('abdul-rahman.jpg');
    $response->assertSee(route('notifications.index'));

    // Welcome Banner
    $response->assertSee('Selamat Datang,');
    $response->assertSee('Abdul Rahman');
    $response->assertSee('Sistem Pengurusan Cuti Staf');
    $response->assertSee('md:w-[72px] md:h-[72px]', false);

    // Main content occupies full available width without narrow max-width
    $response->assertDontSee('max-w-[1440px]');

    // Four Statistics Cards
    $response->assertSee('Jumlah Kelayakan');
    $response->assertSee('Keseluruhan semua jenis cuti');
    $response->assertSee('Baki Semasa');
    $response->assertSee('Baki yang boleh digunakan');
    $response->assertSee('Cuti Diluluskan');
    $response->assertSee('Telah digunakan');
    $response->assertSee('Menunggu Kelulusan');
    $response->assertSee('Dalam proses kelulusan');

    // Middle Section: 3 Panels
    $response->assertSee('Baki Cuti Mengikut Jenis');
    $response->assertSee('Penggunaan Cuti');
    $response->assertSee('Tren Penggunaan Cuti');

    // Bottom Section: 3 Panels
    $response->assertSee('Permohonan Terkini');
    $response->assertSee('Kalender Cuti');
    $response->assertSee('Tindakan Pantas');
    $response->assertSee('Pengumuman');
    $response->assertSee('Makluman Cuti Umum');
});

test('dashboard summary cards compute exact values from database records', function () {
    $user = User::factory()->create([
        'role' => 'staff',
        'leave_balance' => 25,
    ]);

    $annualLeave = LeaveType::firstOrCreate(
        ['code' => 'CR'],
        ['name' => 'Cuti Rehat', 'days_allowed' => 25, 'is_active' => true]
    );

    // Create a leave balance with entitlement 25, brought forward 4, used 0 = 29
    LeaveBalance::updateOrCreate(
        ['user_id' => $user->id, 'leave_type_id' => $annualLeave->id, 'year' => 2026],
        ['entitlement' => 25, 'brought_forward' => 4, 'used' => 0]
    );

    // 1 approved request (12 days)
    LeaveRequest::create([
        'user_id' => $user->id,
        'leave_type' => 'Cuti Kuarantin',
        'start_date' => '2026-10-08',
        'end_date' => '2026-10-19',
        'total_days' => 12,
        'reason' => 'Kuarantin kesihatan',
        'status' => 'approved',
    ]);

    // 1 pending request (1 day)
    LeaveRequest::create([
        'user_id' => $user->id,
        'leave_type' => 'Cuti Rehat',
        'start_date' => '2026-10-26',
        'end_date' => '2026-10-26',
        'total_days' => 1,
        'reason' => 'Urusan keluarga',
        'status' => 'pending',
    ]);

    Volt::actingAs($user)
        ->test('staff.dashboard')
        ->assertSee('Jumlah Kelayakan')
        ->assertSee('Baki Semasa')
        ->assertSee('Cuti Diluluskan')
        ->assertSee('Menunggu Kelulusan')
        ->assertSee('12 hari')
        ->assertSee('1 hari');
});

test('year selector updates summary cards and leave records dynamically', function () {
    $user = User::factory()->create([
        'role' => 'staff',
    ]);

    // 2025 leave
    $leave = LeaveRequest::create([
        'user_id' => $user->id,
        'leave_type' => 'Cuti Rehat',
        'start_date' => '2025-06-10',
        'end_date' => '2025-06-14',
        'total_days' => 5,
        'reason' => 'Cuti tahun lalu',
        'status' => 'approved',
    ]);

    Volt::actingAs($user)
        ->test('staff.dashboard')
        ->set('selectedYear', 2025)
        ->assertSee('5 hari')
        ->assertSee('Cuti Rehat')
        ->call('viewLeave', $leave->id)
        ->assertSee('Cuti tahun lalu');
});

test('calendar month navigation controls work seamlessly across month boundaries', function () {
    $user = User::factory()->create(['role' => 'staff']);

    Volt::actingAs($user)
        ->test('staff.dashboard')
        ->set('calendarMonth', 3)
        ->set('calendarYear', 2026)
        ->assertSee('Mac 2026')
        ->call('nextMonth')
        ->assertSee('April 2026')
        ->call('previousMonth')
        ->assertSee('Mac 2026')
        ->call('previousMonth')
        ->assertSee('Februari 2026');
});

test('calendar month navigation handles year roll over in January and December', function () {
    $user = User::factory()->create(['role' => 'staff']);

    $component = Volt::actingAs($user)
        ->test('staff.dashboard')
        ->set('calendarMonth', 1)
        ->set('calendarYear', 2026)
        ->assertSee('Januari 2026')
        ->call('previousMonth');

    expect($component->get('calendarMonth'))->toBe(12);
    expect($component->get('calendarYear'))->toBe(2025);

    $component->call('nextMonth');
    expect($component->get('calendarMonth'))->toBe(1);
    expect($component->get('calendarYear'))->toBe(2026);
});

test('calendar displays only the authenticated staff leave records', function () {
    $staffA = User::factory()->create(['role' => 'staff']);
    $staffB = User::factory()->create(['role' => 'staff']);

    LeaveRequest::create([
        'user_id' => $staffA->id,
        'leave_type' => 'Cuti Rehat Staf A',
        'start_date' => '2026-10-15',
        'end_date' => '2026-10-15',
        'total_days' => 1,
        'reason' => 'Peribadi A',
        'status' => 'approved',
    ]);

    LeaveRequest::create([
        'user_id' => $staffB->id,
        'leave_type' => 'Cuti Rahsia Staf B',
        'start_date' => '2026-10-15',
        'end_date' => '2026-10-15',
        'total_days' => 1,
        'reason' => 'Peribadi B',
        'status' => 'approved',
    ]);

    Volt::actingAs($staffA)
        ->test('staff.dashboard')
        ->assertSee('Cuti Rehat Staf A')
        ->assertDontSee('Cuti Rahsia Staf B');
});

test('staff dashboard contains no emoji characters anywhere in rendered HTML', function () {
    $user = User::factory()->create([
        'name' => 'Abdul Rahman',
        'role' => 'staff',
        'designation' => 'Pegawai Pentadbiran',
    ]);

    $response = $this->actingAs($user)->get(route('staff.dashboard'));
    $content = $response->getContent();

    $emojiPattern = '/[\x{1F600}-\x{1F64F}\x{1F300}-\x{1F5FF}\x{1F680}-\x{1F6FF}\x{1F700}-\x{1F77F}\x{1F780}-\x{1F7FF}\x{1F800}-\x{1F8FF}\x{1F900}-\x{1F9FF}\x{1FA00}-\x{1FA6F}\x{1FA70}-\x{1FAFF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]/u';

    $matches = [];
    preg_match_all($emojiPattern, $content, $matches);

    expect($matches[0])->toBeEmpty();
});

test('year selector dynamically supports current year and the next 50 years', function () {
    $user = User::factory()->create(['role' => 'staff']);
    $currentYear = (int) date('Y');
    $futureYear50 = $currentYear + 50;

    $response = $this->actingAs($user)->get(route('staff.dashboard'));
    $response->assertStatus(200);

    $response->assertSee("value=\"{$currentYear}\"", false);
    $response->assertSee("value=\"{$futureYear50}\"", false);
    $response->assertSee("Tahun {$futureYear50}");
});

test('server-side year validation safely falls back to current year if invalid year is submitted', function () {
    $user = User::factory()->create(['role' => 'staff']);
    $currentYear = (int) date('Y');

    $component = Volt::actingAs($user)
        ->test('staff.dashboard')
        ->set('selectedYear', 9999);

    expect($component->get('selectedYear'))->toBe($currentYear);
});

test('welcome banner has minimalist navy styling with circular profile picture and gold divider', function () {
    $user = User::factory()->create([
        'name' => 'Abdul Rahman',
        'role' => 'staff',
    ]);

    $response = $this->actingAs($user)->get(route('staff.dashboard'));
    $response->assertStatus(200);
    $response->assertSee('Selamat Datang,');
    $response->assertSee('Abdul Rahman');
    $response->assertSee('Sistem Pengurusan Cuti Staf');
    $response->assertSee('border-amber-400');
    $response->assertDontSee('hero-building.jpg');
});
