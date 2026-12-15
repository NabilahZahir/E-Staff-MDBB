<?php

use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use Carbon\Carbon;
use Livewire\Volt\Volt;

beforeEach(function () {
    $this->cr = LeaveType::firstOrCreate(
        ['code' => 'CR'],
        [
            'name' => 'Cuti Rehat',
            'days_allowed' => 25,
            'requires_document' => false,
            'is_paid' => true,
            'is_active' => true,
        ]
    );

    $this->cs = LeaveType::firstOrCreate(
        ['code' => 'CS'],
        [
            'name' => 'Cuti Sakit',
            'days_allowed' => 15,
            'requires_document' => true,
            'is_paid' => true,
            'is_active' => true,
        ]
    );

    $this->cq = LeaveType::firstOrCreate(
        ['code' => 'CQ'],
        [
            'name' => 'Cuti Kuarantin',
            'days_allowed' => 14,
            'requires_document' => true,
            'is_paid' => true,
            'is_active' => true,
        ]
    );
});

test('authenticated staff can load redesigned baki cuti page with required layout and elements', function () {
    $staff = User::factory()->create([
        'name' => 'Abdul Rahman',
        'role' => 'staff',
        'leave_balance' => 25,
    ]);

    $response = $this->actingAs($staff)->get(route('staff.leaves', ['activeTab' => 'balance']));

    $response->assertStatus(200);

    // Sidebar & Identity
    $response->assertSee('Sistem Pengurusan');
    $response->assertSee('Cuti Staf');
    $response->assertSee('Baki Cuti');

    // Breadcrumb
    $response->assertSee('Utama');
    $response->assertSee('Baki Cuti');

    // Page Header
    $response->assertSee('Ringkasan kelayakan, penggunaan dan baki cuti rasmi anda.');

    // Four summary cards
    $response->assertSee('Jumlah Kelayakan');
    $response->assertSee('Keseluruhan semua jenis cuti');
    $response->assertSee('Baki Semasa');
    $response->assertSee('Baki yang boleh digunakan');
    $response->assertSee('Cuti Diluluskan');
    $response->assertSee('Telah digunakan');
    $response->assertSee('Menunggu Kelulusan');
    $response->assertSee('Dalam proses kelulusan');

    // Table Title
    $response->assertSee('Butiran Baki Cuti Mengikut Jenis');

    // Table 7 columns
    $response->assertSee('Jenis Cuti');
    $response->assertSee('Kod');
    $response->assertSee('Kelayakan (Tahun');
    $response->assertSee('Cuti Diluluskan (Digunakan)');
    $response->assertSee('Baki Semasa (Boleh Digunakan)');
    $response->assertSee('Peratus Penggunaan');
    $response->assertSee('Syarat & Dokumen', false);

    // Table must NOT have 'Tindakan' column
    $response->assertDontSee('<th class="px-6 py-3.5 text-center">Tindakan</th>', false);
    $response->assertDontSee('<th class="px-6 py-3.5">Tindakan</th>', false);

    // Single Mohon Cuti button in table header
    $response->assertSee('Mohon Cuti');

    // Document requirement labels
    $response->assertSee('Tidak wajib');
    $response->assertSee('Wajib (MC)');
});

test('baki cuti summary cards and table calculate numbers accurately from database', function () {
    $staff = User::factory()->create([
        'role' => 'staff',
        'leave_balance' => 25,
    ]);

    $currentYear = (int) date('Y');

    // Create an approved leave request of 5 days CR
    LeaveRequest::create([
        'user_id' => $staff->id,
        'leave_type' => $this->cr->name,
        'leave_type_id' => $this->cr->id,
        'start_date' => Carbon::create($currentYear, 2, 1),
        'end_date' => Carbon::create($currentYear, 2, 5),
        'total_days' => 5,
        'reason' => 'Urusan keluarga',
        'status' => 'approved',
    ]);

    // Create a pending leave request of 3 days CS
    LeaveRequest::create([
        'user_id' => $staff->id,
        'leave_type' => $this->cs->name,
        'leave_type_id' => $this->cs->id,
        'start_date' => Carbon::create($currentYear, 3, 1),
        'end_date' => Carbon::create($currentYear, 3, 3),
        'total_days' => 3,
        'reason' => 'Demam panas',
        'status' => 'pending',
    ]);

    $component = Volt::actingAs($staff)
        ->test('staff.leaves', ['activeTab' => 'balance']);

    // CR entitlement = 25, used = 5, remaining = 20
    // CS entitlement = 15, used = 0 (since pending does not deduct), remaining = 15
    // CQ entitlement = 14, used = 0, remaining = 14
    // Total entitlement = 25 + 15 + 14 = 54
    // Total approved used = 5
    // Total remaining = 49
    // Pending days = 3

    $component->assertSee('54 hari');
    $component->assertSee('49 hari');
    $component->assertSee('5 hari');
    $component->assertSee('3 hari');
});

test('year selector dynamically updates leave balance view', function () {
    $staff = User::factory()->create([
        'role' => 'staff',
        'leave_balance' => 25,
    ]);

    $currentYear = (int) date('Y');
    $previousYear = $currentYear - 1;

    // Create balance record for previous year
    LeaveBalance::create([
        'user_id' => $staff->id,
        'leave_type_id' => $this->cr->id,
        'year' => $previousYear,
        'entitlement' => 25,
        'used' => 10,
        'brought_forward' => 0,
    ]);

    $component = Volt::actingAs($staff)
        ->test('staff.leaves', ['activeTab' => 'balance', 'selectedYear' => $previousYear]);

    $component->assertSet('selectedYear', $previousYear);
    $component->assertSee("Kelayakan (Tahun {$previousYear})");
    $component->assertSee('10 hari'); // used
    $component->assertSee('15 hari'); // remaining
});

test('no emojis exist on baki cuti view', function () {
    $staff = User::factory()->create([
        'role' => 'staff',
        'leave_balance' => 25,
    ]);

    $response = $this->actingAs($staff)->get(route('staff.leaves', ['activeTab' => 'balance']));
    $content = $response->getContent();

    // Check for standard emoji ranges
    $hasEmoji = preg_match('/[\x{1F600}-\x{1F64F}\x{1F300}-\x{1F5FF}\x{1F680}-\x{1F6FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]/u', $content);

    expect($hasEmoji)->toBe(0);
});

