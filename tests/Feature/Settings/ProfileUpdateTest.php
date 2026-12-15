<?php

use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;

test('profile page is strictly read-only without camera icon or edit controls', function () {
    $user = User::factory()->create([
        'name' => 'Nur Nabilah Binti Mohd Zahir',
        'staff_id' => '202563',
        'designation' => 'Pegawai Pentadbiran',
        'phone' => '012-3456789',
    ]);

    $this->actingAs($user);

    $this->get('/settings/profile')
        ->assertOk()
        ->assertSee('Profil Saya')
        ->assertSee('Maklumat Peribadi')
        ->assertSee('Media Sosial')
        ->assertSee('Nur Nabilah Binti Mohd Zahir')
        ->assertSee('202563')
        ->assertDontSee('Sunting Profil')
        ->assertDontSee('Simpan Perubahan')
        ->assertDontSee('profile-photo-upload')
        ->assertDontSee('Muat Naik Gambar')
        ->assertSee('https://pbt.kedah.gov.my/index.php/majlis-daerah-bandar-baharu/', false)
        ->assertSee('https://www.facebook.com/MD.BandarBaharu/', false)
        ->assertSee('https://www.instagram.com/majlisdaerahbandarbaharu/?hl=en', false)
        ->assertSee('https://x.com/mdbandarbaharu', false);
});

test('user can upload, preview, replace, and persist profile photo on dedicated edit-profile page', function () {
    Storage::fake('public');

    $unit = Unit::create([
        'name' => 'Unit Kewangan',
        'code' => 'KEW',
    ]);

    $user = User::factory()->create([
        'unit_id' => $unit->id,
        'department' => $unit->name,
        'designation' => 'Pegawai Pentadbiran N41',
    ]);
    $this->actingAs($user);

    $this->get(route('settings.account.profile'))
        ->assertOk()
        ->assertSee('Kemaskini Maklumat Profil')
        ->assertSee('Muat Naik Gambar');

    $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    $firstPhoto = UploadedFile::fake()->createWithContent('avatar1.png', $pngBinary);

    $component = Volt::test('settings.edit-profile')
        ->set('photo', $firstPhoto)
        ->assertHasNoErrors();

    expect($user->refresh()->profile_photo_path)->toBeNull();

    $component->call('cancelChanges')
        ->assertSet('photo', null);

    expect($user->refresh()->profile_photo_path)->toBeNull();

    $component->set('photo', $firstPhoto)
        ->call('saveProfile')
        ->assertHasNoErrors()
        ->assertSet('photo', null);

    $user->refresh();
    $firstPath = $user->profile_photo_path;

    expect($firstPath)->not->toBeNull();
    Storage::disk('public')->assertExists($firstPath);

    // Reflected system-wide on Staff Dashboard
    $this->get(route('staff.dashboard'))
        ->assertOk()
        ->assertSee($firstPath);

    // Replace with second image and ensure old file is removed
    $secondPhoto = UploadedFile::fake()->createWithContent('avatar2.png', $pngBinary);

    Volt::test('settings.edit-profile')
        ->set('photo', $secondPhoto)
        ->call('saveProfile')
        ->assertHasNoErrors();

    $user->refresh();
    expect($user->profile_photo_path)->not->toEqual($firstPath);
    Storage::disk('public')->assertMissing($firstPath);
    Storage::disk('public')->assertExists($user->profile_photo_path);

    // Reject invalid file type & oversized file
    $invalidFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
    Volt::test('settings.edit-profile')
        ->set('photo', $invalidFile)
        ->assertHasErrors(['photo'])
        ->assertSet('photo', null);

    $oversizedFile = UploadedFile::fake()->createWithContent('huge.png', $pngBinary.str_repeat('0', 2200 * 1024));
    Volt::test('settings.edit-profile')
        ->set('photo', $oversizedFile)
        ->assertHasErrors(['photo'])
        ->assertSet('photo', null);
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Volt::test('settings.delete-user-form')
        ->set('password', 'password')
        ->call('deleteUser');

    $response
        ->assertHasNoErrors()
        ->assertRedirect('/');

    expect($user->fresh())->toBeNull();
    expect(auth()->check())->toBeFalse();
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Volt::test('settings.delete-user-form')
        ->set('password', 'wrong-password')
        ->call('deleteUser');

    $response->assertHasErrors(['password']);

    expect($user->fresh())->not->toBeNull();
});
