<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Volt\Volt as LivewireVolt;

test('login screen can be rendered with split design over animated canvas and mdbb staff elements', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);

    // Brand & Heading & Subtitle
    $response->assertSee('E-Staff+');
    $response->assertSee('Sistem Pengurusan Cuti Staf');
    $response->assertSee('Majlis Daerah Bandar Baharu');
    $response->assertSee('Selamat Kembali');
    $response->assertSee('Sila masukkan maklumat akaun anda.');

    // Labels & Form Inputs
    $response->assertSee('Alamat E-mel');
    $response->assertSee('Kata Laluan');
    $response->assertSee('Log Masuk');
    $response->assertSee('Ingat Saya');
    $response->assertSee('Lupa Kata Laluan?');
    $response->assertSee('Tiada akaun?');
    $response->assertSee('Daftar Sekarang');

    // Divider & Google Login Button & Brand/Hero Assets
    $response->assertSee('atau');
    $response->assertSee('Log Masuk dengan Google');
    $response->assertSee('images/mdbb-logo.png', false);
    $response->assertSee('images/login-hero-art.png', false);

    // Abstract Animated Canvas element
    $response->assertSee('id="lightWaveCanvas"', false);

    // Strictly NO unauthorized social buttons or dev test helpers
    $response->assertDontSee('Apple');
    $response->assertDontSee('Facebook');
    $response->assertDontSee('Pilihan Ujian');
    $response->assertDontSee('Uji Staf');
    $response->assertDontSee('Uji Admin');

    // Strict No-Emoji Check
    $content = $response->getContent();
    $emojiPattern = '/[\x{1F300}-\x{1F9FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}\x{1F600}-\x{1F64F}\x{1F680}-\x{1F6FF}]/u';
    expect(preg_match($emojiPattern, $content))->toBe(0);
});

test('google oauth redirect routes user to official google login', function () {
    $response = $this->get(route('auth.google'));

    $response->assertRedirect();
    $targetUrl = $response->headers->get('Location');
    expect($targetUrl)->toContain('https://accounts.google.com/o/oauth2/v2/auth')
        ->toContain('scope=openid+profile+email')
        ->toContain('response_type=code');
});

test('google callback logs in registered and active staff', function () {
    $staff = User::factory()->create([
        'email' => 'staff.official@mdbb.gov.my',
        'is_active' => true,
    ]);

    Http::fake([
        'https://oauth2.googleapis.com/token' => Http::response([
            'access_token' => 'mock-google-access-token',
        ], 200),
        'https://www.googleapis.com/oauth2/v3/userinfo' => Http::response([
            'email' => 'staff.official@mdbb.gov.my',
            'name' => 'Official Staff',
            'sub' => '1234567890',
        ], 200),
    ]);

    $response = $this->get('/auth/google/callback?code=mock-auth-code');

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($staff);
});

test('google callback rejects unregistered google accounts', function () {
    Http::fake([
        'https://oauth2.googleapis.com/token' => Http::response([
            'access_token' => 'mock-google-access-token',
        ], 200),
        'https://www.googleapis.com/oauth2/v3/userinfo' => Http::response([
            'email' => 'stranger@gmail.com',
            'name' => 'Stranger',
            'sub' => '9876543210',
        ], 200),
    ]);

    $response = $this->get('/auth/google/callback?code=mock-auth-code');

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors(['email']);
    $this->assertGuest();
});

test('google callback blocks deactivated staff account', function () {
    User::factory()->create([
        'email' => 'inactive.staff@mdbb.gov.my',
        'is_active' => false,
    ]);

    Http::fake([
        'https://oauth2.googleapis.com/token' => Http::response([
            'access_token' => 'mock-google-access-token',
        ], 200),
        'https://www.googleapis.com/oauth2/v3/userinfo' => Http::response([
            'email' => 'inactive.staff@mdbb.gov.my',
            'name' => 'Inactive Staff',
        ], 200),
    ]);

    $response = $this->get('/auth/google/callback?code=mock-auth-code');

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors(['email']);
    $this->assertGuest();
});

test('staff can authenticate using staff_id as login identifier', function () {
    $user = User::factory()->create([
        'staff_id' => 'MDBB999',
        'email' => 'staff999@gov.my',
    ]);

    $response = LivewireVolt::test('auth.login')
        ->set('email', 'MDBB999')
        ->set('password', 'password')
        ->call('login');

    $response
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('admin can authenticate with email or staff_id and is redirected to admin dashboard', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'staff_id' => 'ADM-0001',
        'email' => 'admin@gov.my',
        'is_active' => true,
    ]);

    // Email with surrounding whitespace and mixed case
    $response = LivewireVolt::test('auth.login')
        ->set('email', '  Admin@gov.my  ')
        ->set('password', 'password')
        ->call('login');

    $response
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($admin);

    $this->get(route('dashboard'))
        ->assertRedirect(route('admin.dashboard'));

    $this->get(route('admin.dashboard'))
        ->assertOk();

    // Case-insensitive staff_id login
    $this->post('/logout');
    $this->assertGuest();

    LivewireVolt::test('auth.login')
        ->set('email', 'adm-0001')
        ->set('password', 'password')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($admin);
});

test('staff is redirected to staff dashboard and blocked from admin routes', function () {
    $staff = User::factory()->create([
        'role' => 'staff',
        'email' => 'staff@gov.my',
        'is_active' => true,
    ]);

    LivewireVolt::test('auth.login')
        ->set('email', 'staff@gov.my')
        ->set('password', 'password')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($staff);

    $this->get(route('dashboard'))
        ->assertRedirect(route('staff.dashboard'));

    $this->get(route('staff.dashboard'))
        ->assertOk();

    $this->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = LivewireVolt::test('auth.login')
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login');

    $response
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});
