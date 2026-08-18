<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\UniversityEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(): RedirectResponse
    {
        $googleUser = Socialite::driver('google')->stateless()->user();
        $email = $googleUser->getEmail();

        $normalizedEmail = strtolower($email);

        if (! UniversityEmail::passes($normalizedEmail)) {
            return redirect()->route('login')->withErrors([
                'email' => 'You must sign in with a bubt.edu.bd or gmail.com Google account.',
            ]);
        }

        $username = Str::slug($googleUser->getNickname() ?? strtok($email, '@'), '_');
        if (empty($username)) {
            $username = 'bubt_' . Str::random(8);
        }

        while (User::where('username', $username)->exists()) {
            $username = $username . '_' . Str::random(4);
        }

        $user = User::firstOrNew(['email' => $email]);

        if (! $user->exists) {
            $user->username = $username;
            $user->name = $googleUser->getName() ?: $googleUser->getNickname() ?: $username;
            $user->password = Hash::make(Str::random(40));
        }

        $user->provider = 'google';
        $user->provider_id = $googleUser->getId();
        $user->email_verified_at = $user->email_verified_at ?: now();
        $user->save();

        Auth::login($user, true);

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
