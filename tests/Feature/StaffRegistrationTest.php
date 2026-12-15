<?php

use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Volt\Volt;

test('user can choose role as admin during registration when providing valid admin secret code', function () {
    User::query()->delete();
    Unit::query()->delete();
    config(['auth.admin_secret_key' => 'TestAdminSecret#2026']);

    $unit = Unit::firstOrCreate([
        'code' => 'IT_TEST',
    ], [
        'name' => 'Unit Teknologi Maklumat',
        'description' => 'Test Unit',
    ]);

    Volt::test('auth.register')
        ->set('name', 'Pentadbir Pilihan')
        ->set('email', 'adminpilihan@gov.my')
        ->set('role', 'admin')
        ->set('admin_secret_code', 'TestAdminSecret#2026')
        ->set('unit_id', $unit->id)
        ->set('address', 'No 15, Jalan Presint 9, Putrajaya')
        ->set('phone', '019-8887766')
        ->set('password', 'StrongPass@2026')
        ->set('password_confirmation', 'StrongPass@2026')
        ->call('register')
        ->assertHasNoErrors();

    $admin = User::where('email', 'adminpilihan@gov.my')->first();
    expect($admin)->not->toBeNull()
        ->and($admin->role)->toBe('admin')
        ->and($admin->address)->toBe('No 15, Jalan Presint 9, Putrajaya')
        ->and($admin->phone)->toBe('019-8887766');
});

test('user cannot choose role as admin without correct admin secret code', function () {
    User::query()->delete();
    Unit::query()->delete();
    config(['auth.admin_secret_key' => 'TestAdminSecret#2026']);

    $unit = Unit::firstOrCreate(['code' => 'IT_TEST'], ['name' => 'Unit IT']);

    Volt::test('auth.register')
        ->set('name', 'Pentadbir Palsu')
        ->set('email', 'fakeadmin@gov.my')
        ->set('role', 'admin')
        ->set('admin_secret_code', 'WRONGKEY')
        ->set('unit_id', $unit->id)
        ->set('password', 'StrongPass@2026')
        ->set('password_confirmation', 'StrongPass@2026')
        ->call('register')
        ->assertHasErrors(['admin_secret_code']);

    expect(User::where('email', 'fakeadmin@gov.my')->exists())->toBeFalse();
});

test('admin registration fails securely when admin secret key is not configured', function () {
    User::query()->delete();
    Unit::query()->delete();
    config(['auth.admin_secret_key' => null]);

    $unit = Unit::firstOrCreate(['code' => 'IT_TEST'], ['name' => 'Unit IT']);

    Volt::test('auth.register')
        ->set('name', 'Pentadbir Tanpa Konfigurasi')
        ->set('email', 'unconfiguredadmin@gov.my')
        ->set('role', 'admin')
        ->set('admin_secret_code', '')
        ->set('unit_id', $unit->id)
        ->set('password', 'StrongPass@2026')
        ->set('password_confirmation', 'StrongPass@2026')
        ->call('register')
        ->assertHasErrors(['admin_secret_code']);

    expect(User::where('email', 'unconfiguredadmin@gov.my')->exists())->toBeFalse();
});

test('admin cannot create staff with empty or weak password in staff management', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $unit = Unit::firstOrCreate(['code' => 'IT_TEST'], ['name' => 'Unit IT']);

    Volt::actingAs($admin)
        ->test('admin.staff')
        ->set('name', 'Staf Lemah')
        ->set('email', 'weakstaff@gov.my')
        ->set('staff_id', 'STF-9001')
        ->set('unit_id', $unit->id)
        ->set('designation', 'Pegawai IT F41')
        ->set('role', 'staff')
        ->set('password', 'password')
        ->call('saveStaff')
        ->assertHasErrors(['password']);

    expect(User::where('email', 'weakstaff@gov.my')->exists())->toBeFalse();
});

test('admin can create staff with strong password in staff management', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $unit = Unit::firstOrCreate(['code' => 'IT_TEST'], ['name' => 'Unit IT']);

    Volt::actingAs($admin)
        ->test('admin.staff')
        ->set('name', 'Staf Baharu Selamat')
        ->set('email', 'securestaff@gov.my')
        ->set('staff_id', 'STF-9002')
        ->set('unit_id', $unit->id)
        ->set('designation', 'Pegawai IT F41')
        ->set('role', 'staff')
        ->set('password', 'StrongStaff@2026')
        ->call('saveStaff')
        ->assertHasNoErrors();

    $staff = User::where('email', 'securestaff@gov.my')->first();
    expect($staff)->not->toBeNull()
        ->and($staff->must_change_password)->toBeTrue()
        ->and(Hash::check('StrongStaff@2026', $staff->password))->toBeTrue();
});

test('admin can toggle staff user role between staff and admin', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $staff = User::factory()->create(['name' => 'Ali Bin Abu', 'role' => 'staff']);

    Volt::actingAs($admin)
        ->test('admin.staff')
        ->call('toggleUserRole', $staff->id)
        ->assertHasNoErrors();

    expect($staff->fresh()->role)->toBe('admin');

    // Toggle back to staff
    Volt::actingAs($admin)
        ->test('admin.staff')
        ->call('toggleUserRole', $staff->id)
        ->assertHasNoErrors();

    expect($staff->fresh()->role)->toBe('staff');
});

test('authenticated user can view company profile dashboard', function () {
    $user = User::factory()->create(['role' => 'staff']);

    $this->actingAs($user)
        ->get(route('company.profile'))
        ->assertStatus(200)
        ->assertSee('Visi Organisasi')
        ->assertSee('Galeri Pejabat');
});
