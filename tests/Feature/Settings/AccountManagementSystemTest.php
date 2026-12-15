<?php

use App\Mail\PasswordResetOtpMail;
use App\Models\LeaveType;
use App\Models\PasswordOtp;
use App\Models\User;
use App\Notifications\LeaveStatusChangedNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Livewire\Volt\Volt;

test('otp identity verification sends real mail, enforces expiry and attempt limits, and updates password', function () {
    Mail::fake();

    $user = User::factory()->create([
        'email' => 'staf.otp@mdbb.gov.my',
        'phone' => '012-3456789',
        'password' => Hash::make('OldPass@123'),
    ]);

    $this->actingAs($user);

    $capturedCode = null;

    $component = Volt::test('settings.change-password')
        ->call('selectMethod', 'otp')
        ->call('sendVerificationCode')
        ->assertHasNoErrors()
        ->assertSet('otpSent', true);

    Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use ($user, &$capturedCode) {
        $capturedCode = $mail->code;

        return $mail->hasTo($user->email) && strlen($mail->code) === 6;
    });

    expect($capturedCode)->not->toBeNull();

    // Resend within cooldown is blocked
    $component->call('sendVerificationCode')
        ->assertSee('saat sebelum menghantar semula');

    // Wrong code increments attempt count
    $component->set('otpCode', '000000')
        ->call('verifyOtp')
        ->assertSet('otpVerified', false);

    $otpRecord = PasswordOtp::where('user_id', $user->id)->first();
    expect($otpRecord->attempts)->toBe(1);

    // Expired OTP is rejected
    $otpRecord->forceFill(['expires_at' => now()->subMinute()])->save();
    $component->set('otpCode', $capturedCode)
        ->call('verifyOtp')
        ->assertSet('otpVerified', false)
        ->assertSee('tamat tempoh');

    // Restore valid expiry & verify real code
    $otpRecord->forceFill(['expires_at' => now()->addMinutes(4)])->save();
    $component->set('otpCode', $capturedCode)
        ->call('verifyOtp')
        ->assertSet('otpVerified', true)
        ->set('password', 'VerifiedPass@2026')
        ->set('password_confirmation', 'VerifiedPass@2026')
        ->call('updatePasswordViaOtp')
        ->assertHasNoErrors();

    expect(Hash::check('VerifiedPass@2026', $user->refresh()->password))->toBeTrue();
    expect(PasswordOtp::where('user_id', $user->id)->count())->toBe(0);
});

test('sms otp reports missing gateway configuration instead of faking delivery', function () {
    config([
        'services.sms.driver' => 'twilio',
        'services.sms.twilio_sid' => null,
        'services.sms.twilio_token' => null,
        'services.sms.twilio_from' => null,
    ]);

    $user = User::factory()->create(['phone' => '012-3456789']);
    $this->actingAs($user);

    Volt::test('settings.change-password')
        ->call('selectMethod', 'otp')
        ->set('otpChannel', 'sms')
        ->call('sendVerificationCode')
        ->assertSet('otpSent', false)
        ->assertSee('TWILIO_SID');

    expect(PasswordOtp::where('user_id', $user->id)->count())->toBe(0);
});

test('disabling notifications stops new optional notifications without deleting existing records or affecting other users', function () {
    $mutedUser = User::factory()->create(['notifications_enabled' => false]);
    $enabledUser = User::factory()->create(['notifications_enabled' => true]);

    // Pre-existing record kept intact
    $enabledUser->forceFill(['notifications_enabled' => false])->save();
    $mutedUser->notifications()->create([
        'id' => (string) str()->uuid(),
        'type' => LeaveStatusChangedNotification::class,
        'data' => ['title' => 'Rekod Sedia Ada', 'message' => 'Tidak patut dipadam'],
    ]);
    $enabledUser->forceFill(['notifications_enabled' => true])->save();

    $notification = new LeaveStatusChangedNotification(
        title: 'Ujian Notifikasi',
        message: 'Mesej ujian sistem.',
        status: 'approved',
    );

    $mutedUser->notify($notification);
    $enabledUser->notify($notification);

    expect($mutedUser->notifications()->count())->toBe(1);
    expect($mutedUser->notifications()->first()->data['title'])->toBe('Rekod Sedia Ada');
    expect($enabledUser->notifications()->count())->toBe(1);
    expect($enabledUser->notifications()->first()->data['title'])->toBe('Ujian Notifikasi');
});

test('dark mode setting persists across all supported staff pages', function (string $url) {
    LeaveType::firstOrCreate(['code' => 'CR'], ['name' => 'Cuti Rehat', 'days_allowed' => 25]);

    $user = User::factory()->create([
        'role' => 'staff',
        'dark_mode' => true,
    ]);

    $this->actingAs($user)
        ->get($url)
        ->assertOk()
        ->assertSee('class="dark"', false);
})->with([
    'dashboard' => ['/staff/dashboard'],
    'mohon cuti' => ['/staff/leaves?activeTab=apply'],
    'sejarah cuti' => ['/staff/leaves?activeTab=history'],
    'baki cuti' => ['/staff/leaves?activeTab=balance'],
    'ai assistant' => ['/ai-assistant'],
    'profil saya' => ['/settings/profile'],
    'info rasmi' => ['/notifications'],
    'pengurusan akaun' => ['/settings/password'],
    'kemaskini profil' => ['/settings/account/profile'],
    'tukar kata laluan' => ['/settings/account/password'],
]);

test('english language setting translates navigation and page headings across the system', function () {
    $user = User::factory()->create([
        'role' => 'staff',
        'locale' => 'en',
    ]);

    $this->actingAs($user);

    $this->get('/staff/dashboard')
        ->assertOk()
        ->assertSee('Apply Leave')
        ->assertSee('Leave History')
        ->assertSee('Leave Balance')
        ->assertSee('My Profile')
        ->assertSee('Account Management')
        ->assertSee('Total Entitlement')
        ->assertSee('Current Balance')
        ->assertSee('Log Out');

    $this->get('/settings/password')
        ->assertOk()
        ->assertSee('Account Management')
        ->assertSee('Update Profile Information')
        ->assertSee('Change Password')
        ->assertSee('Dark Mode')
        ->assertSee('Language');

    $this->get('/settings/profile')
        ->assertOk()
        ->assertSee('My Profile')
        ->assertSee('Personal Information');
});
