<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    /**
     * Redirect the user to the Google OAuth authentication page.
     */
    public function redirectToGoogle(Request $request): RedirectResponse
    {
        $state = Str::random(40);
        session(['oauth_state' => $state]);

        $clientId = config('services.google.client_id', env('GOOGLE_CLIENT_ID', 'mdbb-google-client-id'));
        $redirectUri = url(config('services.google.redirect', '/auth/google/callback'));

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid profile email',
            'state' => $state,
            'access_type' => 'online',
            'prompt' => 'select_account',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.$query);
    }

    /**
     * Handle callback from Google OAuth.
     */
    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        if ($request->has('error')) {
            return redirect()->route('login')->with('warning', 'Pengesahan Google telah dibatalkan.');
        }

        $code = $request->input('code');
        if (! $code) {
            return redirect()->route('login')->with('warning', 'Kod pengesahan Google tidak dijumpai.');
        }

        $clientId = config('services.google.client_id');
        $clientSecret = config('services.google.client_secret');
        $redirectUri = url(config('services.google.redirect', '/auth/google/callback'));

        // Exchange code for token
        $tokenResponse = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ]);

        if (! $tokenResponse->successful()) {
            return redirect()->route('login')->withErrors([
                'email' => 'Gagal menyambung ke pelayan Google. Sila cuba lagi atau log masuk secara manual.',
            ]);
        }

        $accessToken = $tokenResponse->json('access_token');
        if (! $accessToken) {
            return redirect()->route('login')->withErrors([
                'email' => 'Token pengesahan Google tidak sah. Sila cuba lagi.',
            ]);
        }

        // Fetch user profile from Google UserInfo endpoint
        $userInfoResponse = Http::withToken($accessToken)->get('https://www.googleapis.com/oauth2/v3/userinfo');
        if (! $userInfoResponse->successful()) {
            return redirect()->route('login')->withErrors([
                'email' => 'Gagal mendapatkan maklumat profil daripada Google.',
            ]);
        }

        $googleEmail = $userInfoResponse->json('email');
        if (! $googleEmail) {
            return redirect()->route('login')->withErrors([
                'email' => 'Alamat e-mel Google tidak dijumpai.',
            ]);
        }

        // Requirement: Only staff registered in MDBB database are authorized
        $user = User::where('email', $googleEmail)->first();

        if (! $user) {
            return redirect()->route('login')->withErrors([
                'email' => 'Akaun Google ('.$googleEmail.') tidak berdaftar dalam Sistem MDBB. Sila hubungi Pentadbir MDBB.',
            ]);
        }

        if (! $user->is_active) {
            return redirect()->route('login')->withErrors([
                'email' => 'Akaun anda telah dinyahaktifkan oleh Pentadbir MDBB. Sila hubungi Bahagian Pentadbiran.',
            ]);
        }

        Auth::login($user, remember: true);
        session()->regenerate();

        if ($user->must_change_password) {
            session()->flash('warning', 'Sila kemas kini kata laluan akaun anda.');
            return redirect()->intended(route('settings.password'));
        }

        return redirect()->intended(route('dashboard'));
    }
}

