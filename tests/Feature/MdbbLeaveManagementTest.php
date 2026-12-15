<?php

use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use Livewire\Volt\Volt;

beforeEach(function () {
    // Ensure default leave types exist
    $this->annualLeave = LeaveType::firstOrCreate(
        ['code' => 'CR'],
        [
            'name' => 'Cuti Rehat',
            'days_allowed' => 25,
            'requires_document' => false,
            'is_paid' => true,
            'is_active' => true,
        ]
    );

    $this->sickLeave = LeaveType::firstOrCreate(
        ['code' => 'CS'],
        [
            'name' => 'Cuti Sakit',
            'days_allowed' => 15,
            'requires_document' => true,
            'is_paid' => true,
            'is_active' => true,
        ]
    );
});

test('staff can apply for leave online and total days is calculated', function () {
    $staff = User::factory()->create([
        'role' => 'staff',
        'leave_balance' => 25,
        'is_active' => true,
    ]);

    Volt::actingAs($staff)
        ->test('staff.leaves')
        ->set('leave_type_id', $this->annualLeave->id)
        ->set('leave_type', 'Cuti Rehat')
        ->set('start_date', '2026-11-10')
        ->set('end_date', '2026-11-12')
        ->set('reason', 'Urusan peribadi di kampung')
        ->call('submitLeave')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('leave_requests', [
        'user_id' => $staff->id,
        'leave_type' => 'Cuti Rehat',
        'total_days' => 3,
        'status' => 'pending',
    ]);

    // Pending status must NOT deduct balance yet
    expect($staff->fresh()->leave_balance)->toBe(25);
});

test('system prevents overlapping leave applications for the same staff', function () {
    $staff = User::factory()->create([
        'role' => 'staff',
        'leave_balance' => 25,
    ]);

    // Existing pending leave
    LeaveRequest::create([
        'user_id' => $staff->id,
        'leave_type' => 'Cuti Rehat',
        'leave_type_id' => $this->annualLeave->id,
        'start_date' => '2026-11-10',
        'end_date' => '2026-11-15',
        'total_days' => 6,
        'reason' => 'Permohonan sedia ada',
        'status' => 'pending',
    ]);

    // Try applying with overlapping dates
    Volt::actingAs($staff)
        ->test('staff.leaves')
        ->set('leave_type_id', $this->annualLeave->id)
        ->set('leave_type', 'Cuti Rehat')
        ->set('start_date', '2026-11-12')
        ->set('end_date', '2026-11-18')
        ->set('reason', 'Cuba bertindih')
        ->call('submitLeave')
        ->assertHasErrors(['start_date']);
});

test('system prevents applying if total days exceeds remaining leave balance', function () {
    $staff = User::factory()->create([
        'role' => 'staff',
        'leave_balance' => 2, // only 2 days left
    ]);

    // Try applying for 5 days
    Volt::actingAs($staff)
        ->test('staff.leaves')
        ->set('leave_type_id', $this->annualLeave->id)
        ->set('leave_type', 'Cuti Rehat')
        ->set('start_date', '2026-11-01')
        ->set('end_date', '2026-11-05') // 5 days
        ->set('reason', 'Melebihi baki')
        ->call('submitLeave')
        ->assertHasErrors(['end_date']);
});

test('approver can review and approve leave which deducts balance', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $staff = User::factory()->create(['role' => 'staff', 'leave_balance' => 20]);

    $year = (int) date('Y');
    $balance = LeaveBalance::create([
        'user_id' => $staff->id,
        'leave_type_id' => $this->annualLeave->id,
        'year' => $year,
        'entitlement' => 20,
        'brought_forward' => 0,
        'used' => 0,
    ]);

    $leave = LeaveRequest::create([
        'user_id' => $staff->id,
        'leave_type' => 'Cuti Rehat',
        'leave_type_id' => $this->annualLeave->id,
        'start_date' => date('Y').'-12-01',
        'end_date' => date('Y').'-12-04',
        'total_days' => 4,
        'reason' => 'Bercuti bersama keluarga',
        'status' => 'pending',
    ]);

    Volt::actingAs($admin)
        ->test('admin.leaves-mcs')
        ->set('selectedType', 'leave')
        ->set('selectedItem', $leave)
        ->set('actionType', 'approve')
        ->set('admin_remarks', 'Diluluskan oleh Pengarah Bahagian')
        ->call('processAction')
        ->assertHasNoErrors();

    expect($leave->fresh()->status)->toBe('approved')
        ->and($staff->fresh()->leave_balance)->toBe(16)
        ->and($balance->fresh()->used)->toBe(4)
        ->and($balance->fresh()->remaining)->toBe(16);
});

test('approver can reject leave with mandatory rejection reason and balance is not deducted', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $staff = User::factory()->create(['role' => 'staff', 'leave_balance' => 20]);

    $leave = LeaveRequest::create([
        'user_id' => $staff->id,
        'leave_type' => 'Cuti Rehat',
        'leave_type_id' => $this->annualLeave->id,
        'start_date' => '2026-11-20',
        'end_date' => '2026-11-22',
        'total_days' => 3,
        'reason' => 'Urusan peribadi',
        'status' => 'pending',
    ]);

    // Reject without remarks fails validation
    Volt::actingAs($admin)
        ->test('admin.leaves-mcs')
        ->set('selectedType', 'leave')
        ->set('selectedItem', $leave)
        ->set('actionType', 'reject')
        ->set('admin_remarks', '')
        ->call('processAction')
        ->assertHasErrors(['admin_remarks']);

    expect($leave->fresh()->status)->toBe('pending');

    // Reject with proper reason succeeds
    Volt::actingAs($admin)
        ->test('admin.leaves-mcs')
        ->set('selectedType', 'leave')
        ->set('selectedItem', $leave)
        ->set('actionType', 'reject')
        ->set('admin_remarks', 'Keperluan operasi mendesak pada tarikh audit')
        ->call('processAction')
        ->assertHasNoErrors();

    expect($leave->fresh()->status)->toBe('rejected')
        ->and($leave->fresh()->rejection_reason)->toBe('Keperluan operasi mendesak pada tarikh audit')
        ->and($staff->fresh()->leave_balance)->toBe(20); // Not deducted!
});

test('staff can view rejection reason in my leave history', function () {
    $staff = User::factory()->create(['role' => 'staff']);

    LeaveRequest::create([
        'user_id' => $staff->id,
        'leave_type' => 'Cuti Rehat',
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-02',
        'total_days' => 2,
        'reason' => 'Cuti rehat',
        'status' => 'rejected',
        'rejection_reason' => 'Kekurangan staf di kaunter perkhidmatan utama',
        'admin_remarks' => 'Kekurangan staf di kaunter perkhidmatan utama',
    ]);

    Volt::actingAs($staff)
        ->test('staff.leaves')
        ->assertSee('Kekurangan staf di kaunter perkhidmatan utama')
        ->assertSee('Ditolak');
});

test('deactivated staff account cannot log in', function () {
    $inactiveStaff = User::factory()->create([
        'email' => 'inactive@mdbb.gov.my',
        'password' => bcrypt('password123'),
        'role' => 'staff',
        'is_active' => false,
    ]);

    Volt::test('auth.login')
        ->set('email', 'inactive@mdbb.gov.my')
        ->set('password', 'password123')
        ->call('login')
        ->assertHasErrors(['email']);

    $this->assertGuest();
});

test('admin can manage staff opening leave balances and brought forward records', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $staff = User::factory()->create(['role' => 'staff', 'leave_balance' => 25]);

    $year = (int) date('Y');

    Volt::actingAs($admin)
        ->test('admin.leave-balances')
        ->set('user_id', $staff->id)
        ->set('leave_type_id', $this->annualLeave->id)
        ->set('year', $year)
        ->set('entitlement', 25)
        ->set('brought_forward', 5)
        ->set('used', 0)
        ->set('notes', 'Baki awal disahkan daripada Buku Rekod Cuti Perkhidmatan MDBB 2025')
        ->call('saveBalance')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('leave_balances', [
        'user_id' => $staff->id,
        'leave_type_id' => $this->annualLeave->id,
        'year' => $year,
        'entitlement' => 25,
        'brought_forward' => 5,
        'used' => 0,
    ]);

    // Baki semasa = 25 + 5 - 0 = 30
    expect($staff->fresh()->leave_balance)->toBe(30);
});

test('admin can create and manage leave types', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    Volt::actingAs($admin)
        ->test('admin.leave-types')
        ->set('name', 'Cuti Belajar Bergaji Penuh')
        ->set('code', 'CBBP')
        ->set('days_allowed', 180)
        ->set('requires_document', true)
        ->set('is_paid', true)
        ->set('is_active', true)
        ->set('description', 'Cuti melanjutkan pengajian atas tajaan kerajaan.')
        ->call('saveType')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('leave_types', [
        'name' => 'Cuti Belajar Bergaji Penuh',
        'code' => 'CBBP',
        'days_allowed' => 180,
    ]);
});
