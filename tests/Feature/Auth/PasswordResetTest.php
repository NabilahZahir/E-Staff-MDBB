<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Volt\Volt;

test('reset password link screen can be rendered', function () {
    $response = $this->get('/forgot-password');

    $response->assertStatus(200)
        ->assertSee('Lupa Kata Laluan?')
        ->assertSee('Hantar Pautan Tetapan Semula');
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    Volt::test('auth.forgot-password')
        ->set('email', $user->email)
        ->call('sendPasswordResetLink')
        ->assertHasNoErrors();

    Notification::assertSentTo($user, ResetPassword::class);
});

test('reset password screen can be rendered without permanent password checklist', function () {
    Notification::fake();

    $user = User::factory()->create();

    Volt::test('auth.forgot-password')
        ->set('email', $user->email)
        ->call('sendPasswordResetLink');

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
        $response = $this->get('/reset-password/'.$notification->token);

        $response->assertStatus(200)
            ->assertSee('Tetapkan Semula Kata Laluan')
            ->assertDontSee('Minimum 8 aksara')
            ->assertDontSee('Tahap Kekuatan Kata Laluan');

        return true;
    });
});

test('password reset enforces strong password complexity rules', function () {
    Notification::fake();

    $user = User::factory()->create();

    Volt::test('auth.forgot-password')
        ->set('email', $user->email)
        ->call('sendPasswordResetLink');

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = Volt::test('auth.reset-password', ['token' => $notification->token])
            ->set('email', $user->email)
            ->set('password', 'weakpass')
            ->set('password_confirmation', 'weakpass')
            ->call('resetPassword');

        $response->assertHasErrors(['password'])
            ->assertSee('Kata laluan anda tidak memenuhi keperluan keselamatan.');

        return true;
    });
});

test('password can be reset with valid token and strong password', function () {
    Notification::fake();

    $user = User::factory()->create();

    Volt::test('auth.forgot-password')
        ->set('email', $user->email)
        ->call('sendPasswordResetLink');

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = Volt::test('auth.reset-password', ['token' => $notification->token])
            ->set('email', $user->email)
            ->set('password', 'ResetStrong@2026')
            ->set('password_confirmation', 'ResetStrong@2026')
            ->call('resetPassword');

        $response
            ->assertHasNoErrors()
            ->assertRedirect(route('login', absolute: false));

        expect(Hash::check('ResetStrong@2026', $user->refresh()->password))->toBeTrue();

        return true;
    });
});
