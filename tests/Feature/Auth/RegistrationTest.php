<?php

use App\Models\User;
use Livewire\Volt\Volt;

test('registration screen renders redesigned user registration layout without permanent password rules checklist', function () {
    $response = $this->get('/register');

    $response->assertStatus(200)
        ->assertSee('Pendaftaran Akaun Pengguna')
        ->assertSee('Pilih Peranan Akaun (Role)')
        ->assertSee('Pengguna Staf MDBB')
        ->assertSee('Pentadbir (Admin)')
        ->assertSee('Maklumat Peribadi')
        ->assertSee('Sudah mempunyai akaun?')
        ->assertDontSee('Keperluan Kata Laluan')
        ->assertDontSee('Minimum 8 aksara');
});

test('registration rejects weak passwords with specific missing requirements reminder', function (string $weakPassword, string $expectedMissing) {
    $response = Volt::test('auth.register')
        ->set('name', 'Staf Ujian')
        ->set('email', 'weak@example.com')
        ->set('password', $weakPassword)
        ->set('password_confirmation', $weakPassword)
        ->call('register');

    $response->assertHasErrors(['password'])
        ->assertSee('Kata laluan anda tidak memenuhi keperluan keselamatan.')
        ->assertSee($expectedMissing)
        ->assertDontSee($weakPassword);

    $this->assertGuest();
})->with([
    'too short' => ['Ab1!', 'sekurang-kurangnya 8 aksara'],
    'missing uppercase' => ['lower123!', 'sekurang-kurangnya satu huruf besar (A-Z)'],
    'missing lowercase' => ['UPPER123!', 'sekurang-kurangnya satu huruf kecil (a-z)'],
    'missing number' => ['NoNumber!!', 'sekurang-kurangnya satu nombor (0-9)'],
    'missing special char' => ['NoSymbol123', 'sekurang-kurangnya satu aksara khas (!@#$%^&*)'],
]);

test('new users can register with strong password and login normally without forced password change', function () {
    $response = Volt::test('auth.register')
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->set('password', 'StrongPass@2026')
        ->set('password_confirmation', 'StrongPass@2026')
        ->call('register');

    $response
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'test@example.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->must_change_password)->toBeFalse();

    $this->assertAuthenticatedAs($user);

    // Log out and log in normally via /login -> dashboard
    $this->post('/logout');
    $this->assertGuest();

    Volt::test('auth.login')
        ->set('email', 'test@example.com')
        ->set('password', 'StrongPass@2026')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});
