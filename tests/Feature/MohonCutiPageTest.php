<?php

use App\Models\LeaveType;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;

beforeEach(function () {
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

test('authenticated staff can load mohon cuti page with approved layout and form card', function () {
    $staff = User::factory()->create([
        'role' => 'staff',
        'leave_balance' => 25,
    ]);

    $response = $this->actingAs($staff)->get(route('staff.leaves', ['activeTab' => 'apply']));

    $response->assertStatus(200);
    $response->assertSee('Borang Permohonan Cuti');
    $response->assertSee('Mohon Cuti');
    $response->assertSee('Hantar permohonan cuti anda untuk kelulusan pegawai pelulus.');
    $response->assertSee('Jenis Cuti');
    $response->assertSee('Tarikh Mula');
    $response->assertSee('Tarikh Tamat');
    $response->assertSee('Bilangan Hari');
    $response->assertSee('Dikira secara automatik');
    $response->assertSee('Sebab / Tujuan Cuti');
    $response->assertSee('Dokumen Sokongan');
    $response->assertSee('Pilih Fail');
    $response->assertSee('Batal');
    $response->assertSee('Hantar Permohonan');

    // Verify duplicate sections are completely removed from the Mohon Cuti page
    $response->assertDontSee('Permohonan Terkini');
    $response->assertDontSee('Ringkasan Baki Cuti');
});

test('mohon cuti page contains zero emoji characters', function () {
    $staff = User::factory()->create([
        'role' => 'staff',
        'leave_balance' => 25,
    ]);

    $response = $this->actingAs($staff)->get(route('staff.leaves', ['activeTab' => 'apply']));
    $content = $response->getContent();

    // Regex to match unicode emojis
    $emojiPattern = '/[\x{1F300}-\x{1FAFF}\x{1F600}-\x{1F64F}\x{1F680}-\x{1F6FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]/u';

    expect(preg_match($emojiPattern, $content))->toBe(0);
});

test('mohon cuti calculates duration automatically when dates change', function () {
    $staff = User::factory()->create(['role' => 'staff']);

    Volt::actingAs($staff)
        ->test('staff.leaves', ['activeTab' => 'apply'])
        ->assertSet('calculatedDays', null)
        ->set('start_date', '2026-11-01')
        ->set('end_date', '2026-11-05')
        ->assertSet('calculatedDays', 5)
        ->assertSee('5 Hari');
});

test('mohon cuti validates required fields on submission', function () {
    $staff = User::factory()->create(['role' => 'staff']);

    Volt::actingAs($staff)
        ->test('staff.leaves', ['activeTab' => 'apply'])
        ->set('leave_type', '')
        ->set('start_date', '')
        ->set('end_date', '')
        ->set('reason', '')
        ->call('submitLeave')
        ->assertHasErrors(['leave_type', 'start_date', 'end_date', 'reason']);
});

test('mohon cuti submits application securely and stores uploaded document', function () {
    Storage::fake('public');

    $staff = User::factory()->create([
        'role' => 'staff',
        'leave_balance' => 20,
    ]);

    $file = UploadedFile::fake()->create('dokumen_sokongan.pdf', 1024, 'application/pdf');

    Volt::actingAs($staff)
        ->test('staff.leaves', ['activeTab' => 'apply'])
        ->set('leave_type_id', $this->annualLeave->id)
        ->set('start_date', '2026-11-16')
        ->set('end_date', '2026-11-18')
        ->set('reason', 'Menghadiri kenduri perkahwinan keluarga di Pulau Pinang')
        ->set('document', $file)
        ->call('submitLeave')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('leave_requests', [
        'user_id' => $staff->id,
        'leave_type' => 'Cuti Rehat',
        'leave_type_id' => $this->annualLeave->id,
        'start_date' => '2026-11-16 00:00:00',
        'end_date' => '2026-11-18 00:00:00',
        'total_days' => 3,
        'status' => 'pending',
    ]);

    Storage::disk('public')->assertExists('leave-documents/'.$file->hashName());
});

test('mohon cuti rejects invalid date ranges where end date is earlier than start date', function () {
    $staff = User::factory()->create(['role' => 'staff']);

    Volt::actingAs($staff)
        ->test('staff.leaves', ['activeTab' => 'apply'])
        ->set('start_date', '2026-11-20')
        ->set('end_date', '2026-11-15')
        ->assertHasErrors(['end_date'])
        ->assertSet('calculatedDays', null);
});

test('authorised staff can preview their uploaded leave document inline', function () {
    Storage::fake('public');

    $staff = User::factory()->create(['role' => 'staff']);
    $file = UploadedFile::fake()->create('sijil-sakit.pdf', 500, 'application/pdf');
    $path = $file->store('leave-documents', 'public');

    $leave = \App\Models\LeaveRequest::create([
        'user_id' => $staff->id,
        'leave_type' => 'Cuti Sakit',
        'leave_type_id' => $this->sickLeave->id,
        'start_date' => '2026-11-02',
        'end_date' => '2026-11-03',
        'total_days' => 2,
        'reason' => 'Demam panas',
        'document_path' => $path,
        'status' => 'pending',
    ]);

    $response = $this->actingAs($staff)->get(route('staff.leaves.document', $leave->id));

    $response->assertStatus(200);
    $response->assertHeader('Content-Disposition', 'inline; filename="dokumen-cuti-'.$leave->id.'.pdf"');
});

test('authorised staff can download their uploaded leave document', function () {
    Storage::fake('public');

    $staff = User::factory()->create(['role' => 'staff']);
    $file = UploadedFile::fake()->create('sijil-sakit.pdf', 500, 'application/pdf');
    $path = $file->store('leave-documents', 'public');

    $leave = \App\Models\LeaveRequest::create([
        'user_id' => $staff->id,
        'leave_type' => 'Cuti Sakit',
        'leave_type_id' => $this->sickLeave->id,
        'start_date' => '2026-11-02',
        'end_date' => '2026-11-03',
        'total_days' => 2,
        'reason' => 'Demam panas',
        'document_path' => $path,
        'status' => 'pending',
    ]);

    $response = $this->actingAs($staff)->get(route('staff.leaves.document', ['leaveRequest' => $leave->id, 'download' => 1]));

    $response->assertStatus(200);
    $response->assertHeader('Content-Disposition', 'attachment; filename="dokumen-cuti-'.$leave->id.'.pdf"');
});

test('unauthorised staff cannot access another staff leave document', function () {
    Storage::fake('public');

    $owner = User::factory()->create(['role' => 'staff']);
    $otherStaff = User::factory()->create(['role' => 'staff']);
    $file = UploadedFile::fake()->create('dokumen-rahsia.pdf', 500, 'application/pdf');
    $path = $file->store('leave-documents', 'public');

    $leave = \App\Models\LeaveRequest::create([
        'user_id' => $owner->id,
        'leave_type' => 'Cuti Sakit',
        'leave_type_id' => $this->sickLeave->id,
        'start_date' => '2026-11-02',
        'end_date' => '2026-11-03',
        'total_days' => 2,
        'reason' => 'Urusan peribadi',
        'document_path' => $path,
        'status' => 'pending',
    ]);

    $response = $this->actingAs($otherStaff)->get(route('staff.leaves.document', $leave->id));

    $response->assertStatus(403);
});

test('admin can view staff leave document', function () {
    Storage::fake('public');

    $owner = User::factory()->create(['role' => 'staff']);
    $admin = User::factory()->create(['role' => 'admin']);
    $file = UploadedFile::fake()->create('surat.pdf', 500, 'application/pdf');
    $path = $file->store('leave-documents', 'public');

    $leave = \App\Models\LeaveRequest::create([
        'user_id' => $owner->id,
        'leave_type' => 'Cuti Sakit',
        'leave_type_id' => $this->sickLeave->id,
        'start_date' => '2026-11-02',
        'end_date' => '2026-11-03',
        'total_days' => 2,
        'reason' => 'Rawatan',
        'document_path' => $path,
        'status' => 'pending',
    ]);

    $response = $this->actingAs($admin)->get(route('staff.leaves.document', $leave->id));

    $response->assertStatus(200);
});

test('requesting non-existent leave document returns 404', function () {
    $staff = User::factory()->create(['role' => 'staff']);

    $leave = \App\Models\LeaveRequest::create([
        'user_id' => $staff->id,
        'leave_type' => 'Cuti Rehat',
        'leave_type_id' => $this->annualLeave->id,
        'start_date' => '2026-11-02',
        'end_date' => '2026-11-03',
        'total_days' => 2,
        'reason' => 'Cuti Rehat',
        'document_path' => null,
        'status' => 'pending',
    ]);

    $response = $this->actingAs($staff)->get(route('staff.leaves.document', $leave->id));

    $response->assertStatus(404);
});

