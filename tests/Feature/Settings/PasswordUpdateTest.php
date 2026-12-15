<?php

use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Volt\Volt;

test('account management page displays all five settings rows with dedicated navigation links', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('settings.password'))
        ->assertOk()
        ->assertSee('Pengurusan Akaun')
        ->assertSee('Kemaskini Maklumat Profil')
        ->assertSee('Tukar Kata Laluan')
        ->assertSee('Notifikasi')
        ->assertSee('Mod Gelap')
        ->assertSee('Bahasa')
        ->assertSee(route('settings.account.profile'), false)
        ->assertSee(route('settings.account.password'), false);
});

test('user can update all six personal info fields on dedicated edit-profile page', function () {
    $unit = Unit::create([
        'name' => 'Unit Kewangan',
        'code' => 'KEW',
    ]);

    $user = User::factory()->create([
        'role' => 'staff',
        'staff_id' => 'STF-1001',
    ]);

    $this->actingAs($user);

    Volt::test('settings.edit-profile')
        ->set('name', 'Nur Nabilah Updated')
        ->set('email', 'nabilah.updated@mdbb.gov.my')
        ->set('staff_id', '202888')
        ->set('phone', '019-8877665')
        ->set('department', 'Unit Kewangan')
        ->set('designation', 'Pegawai Pentadbiran N41')
        ->call('saveProfile')
        ->assertHasNoErrors();

    $user->refresh();
    expect($user->name)->toEqual('Nur Nabilah Updated');
    expect($user->email)->toEqual('nabilah.updated@mdbb.gov.my');
    expect($user->staff_id)->toEqual('202888');
    expect($user->phone)->toEqual('019-8877665');
    expect($user->unit_id)->toEqual($unit->id);
    expect($user->department)->toEqual('Unit Kewangan');
    expect($user->designation)->toEqual('Pegawai Pentadbiran N41');
    expect($user->email_verified_at)->toBeNull();
});

test('email verification status is unchanged when email address is unchanged', function () {
    $user = User::factory()->create([
        'department' => 'Bahagian Pentadbiran Utama',
        'designation' => 'Pegawai Pentadbiran N41',
    ]);

    $this->actingAs($user);

    Volt::test('settings.edit-profile')
        ->set('name', 'Updated Name Only')
        ->set('email', $user->email)
        ->call('saveProfile')
        ->assertHasNoErrors();

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('batal button on edit-profile discards unsaved edits', function () {
    $user = User::factory()->create([
        'name' => 'Original Name',
        'staff_id' => 'STF-1001',
        'phone' => '012-1112222',
    ]);

    $this->actingAs($user);

    Volt::test('settings.edit-profile')
        ->set('name', 'Unsaved Name')
        ->set('staff_id', 'UNSAVED-999')
        ->set('phone', '019-9998888')
        ->call('cancelChanges')
        ->assertSet('name', 'Original Name')
        ->assertSet('staff_id', 'STF-1001')
        ->assertSet('phone', '012-1112222');

    expect($user->refresh()->name)->toEqual('Original Name');
});

test('email uniqueness, staff id uniqueness, and phone format are validated on edit-profile', function () {
    $existing = User::factory()->create([
        'email' => 'taken@mdbb.gov.my',
        'staff_id' => 'STF-TAKEN',
    ]);
    $user = User::factory()->create();

    $this->actingAs($user);

    Volt::test('settings.edit-profile')
        ->set('email', $existing->email)
        ->set('staff_id', $existing->staff_id)
        ->set('phone', 'abc-invalid')
        ->call('saveProfile')
        ->assertHasErrors(['email', 'staff_id', 'phone']);
});

test('password can be updated directly when meeting all mandatory complexity rules', function () {
    $user = User::factory()->create([
        'password' => Hash::make('OldPass@123'),
    ]);

    $this->actingAs($user);

    Volt::test('settings.change-password')
        ->set('current_password', 'OldPass@123')
        ->set('password', 'NewStrong@123')
        ->set('password_confirmation', 'NewStrong@123')
        ->call('updatePasswordDirect')
        ->assertHasNoErrors();

    expect(Hash::check('NewStrong@123', $user->refresh()->password))->toBeTrue();
});

test('change password page omits permanent rules checklist and enforces complexity on submit', function () {
    $user = User::factory()->create([
        'password' => Hash::make('OldPass@123'),
    ]);

    $this->actingAs($user);

    $this->get(route('settings.account.password'))
        ->assertOk()
        ->assertDontSee('Tahap Kekuatan Kata Laluan')
        ->assertDontSee('Minimum 8 aksara');

    Volt::test('settings.change-password')
        ->set('current_password', 'OldPass@123')
        ->set('password', 'onlylower1')
        ->set('password_confirmation', 'onlylower1')
        ->call('updatePasswordDirect')
        ->assertHasErrors(['password'])
        ->assertSee('Kata laluan anda tidak memenuhi keperluan keselamatan.')
        ->assertSee('sekurang-kurangnya satu huruf besar (A-Z)')
        ->assertSee('sekurang-kurangnya satu aksara khas (!@#$%^&*)');

    expect(Hash::check('OldPass@123', $user->refresh()->password))->toBeTrue();
});

test('weak password and wrong current password are rejected on backend', function () {
    $user = User::factory()->create([
        'password' => Hash::make('OldPass@123'),
    ]);

    $this->actingAs($user);

    Volt::test('settings.change-password')
        ->set('current_password', 'wrong-password')
        ->set('password', 'weak')
        ->set('password_confirmation', 'weak')
        ->call('updatePasswordDirect')
        ->assertHasErrors(['current_password', 'password']);

    expect(Hash::check('OldPass@123', $user->refresh()->password))->toBeTrue();
});

test('user can persist notifications, dark mode, and language preferences in database', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Volt::test('settings.password')
        ->assertSet('notifications_enabled', true)
        ->call('toggleNotifications')
        ->assertSet('notifications_enabled', false)
        ->call('toggleDarkMode')
        ->assertSet('dark_mode', true)
        ->set('locale', 'en');

    $user->refresh();
    expect($user->notifications_enabled)->toBeFalse();
    expect($user->dark_mode)->toBeTrue();
    expect($user->locale)->toBe('en');
});
