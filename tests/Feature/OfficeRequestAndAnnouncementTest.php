<?php

use App\Models\Announcement;
use App\Models\OfficeRequest;
use App\Models\User;
use Livewire\Volt\Volt;

test('staff can submit office request and admin can approve it', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $admin = User::factory()->create(['role' => 'admin']);

    // Staff submits office request
    Volt::actingAs($staff)
        ->test('staff.office-requests')
        ->set('request_type', 'Bekalan Alat Tulis')
        ->set('item_details', '3 Ream Kertas A4 & 1 Box Pen Biru')
        ->set('reason', 'Stok bilik mesyuarat kehabisan')
        ->set('priority', 'Normal')
        ->call('submitRequest')
        ->assertHasNoErrors();

    $req = OfficeRequest::where('user_id', $staff->id)->first();
    expect($req)->not->toBeNull()
        ->and($req->status)->toBe('pending');

    // Admin approves request
    Volt::actingAs($admin)
        ->test('admin.office-requests')
        ->call('openActionModal', $req->id)
        ->set('newStatus', 'approved')
        ->set('adminRemarks', 'Sila ambil di stor aras 1')
        ->call('updateStatus')
        ->assertHasNoErrors();

    expect($req->fresh()->status)->toBe('approved');
});

test('admin can create and pin announcement for staff to see', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $staff = User::factory()->create(['role' => 'staff']);

    Volt::actingAs($admin)
        ->test('admin.announcements')
        ->set('title', 'Pekeliling Waktu Kerja Fleksi Ramadan')
        ->set('content', 'Pengurusan waktu kerja baharu terpakai mulai minggu hadapan.')
        ->set('type', 'info')
        ->set('is_pinned', true)
        ->call('createAnnouncement')
        ->assertHasNoErrors();

    $ann = Announcement::where('title', 'Pekeliling Waktu Kerja Fleksi Ramadan')->first();
    expect($ann)->not->toBeNull()
        ->and($ann->is_pinned)->toBeTrue();

    // Staff views announcements
    Volt::actingAs($staff)
        ->test('staff.announcements')
        ->assertSee('Pekeliling Waktu Kerja Fleksi Ramadan');
});

test('notifications and announcements pages display Info & Pengumuman Rasmi empty state cleanly', function () {
    $staff = User::factory()->create(['role' => 'staff']);

    $this->actingAs($staff)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Info & Pengumuman Rasmi')
        ->assertSee('Tiada Pengumuman');

    $this->actingAs($staff)
        ->get(route('staff.announcements'))
        ->assertOk()
        ->assertSee('Info & Pengumuman Rasmi')
        ->assertSee('Tiada Pengumuman');
});
