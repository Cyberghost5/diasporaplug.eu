<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $fillData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        if (array_key_exists('preferred_locale', $validated)) {
            $fillData['preferred_locale'] = $validated['preferred_locale'];
        }

        $user->fill($fillData);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($request->boolean('remove_avatar')) {
            $user->removeAvatar();
        } elseif ($request->hasFile('avatar')) {
            $user->updateAvatarFromUpload($request->file('avatar'));
        }

        if (array_key_exists('preferred_locale', $validated)) {
            if (empty($validated['preferred_locale'])) {
                $request->session()->forget('locale');
                Cookie::queue(Cookie::forget('dp_locale'));
            } else {
                $request->session()->put('locale', $validated['preferred_locale']);
                Cookie::queue('dp_locale', $validated['preferred_locale'], 60 * 24 * 365);
            }
        }

        return Redirect::route('profile.edit');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
