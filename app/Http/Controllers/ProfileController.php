<?php

namespace App\Http\Controllers;

use App\Http\Requests\PasswordUpdateRequest;
use App\Http\Requests\ProfileUpdateRequest;
use App\Support\ImageUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('profile.edit', [
            'user' => $user,
            'client' => $user->isClient() ? $user->ensureClient() : null,
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->safe()->except('avatar');

        if ($request->hasFile('avatar')) {
            $newAvatar = ImageUploader::store($request->file('avatar'), 'images/users');
            ImageUploader::delete($user->avatar);
            $data['avatar'] = $newAvatar;
        }

        if ($data['email'] !== $user->email) {
            $data['email_verified_at'] = null;
        }

        $user->update($data);

        if ($user->isClient()) {
            [$firstName, $lastName] = $user->nameParts();
            $user->ensureClient()->update([
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $user->email,
            ]);
        }

        return back()->with('success', 'Profil mis à jour avec succès.');
    }

    public function updateClient(Request $request): RedirectResponse
    {
        abort_if($request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
        ]);

        $request->user()->ensureClient()->update([
            'phone' => $validated['phone'] ?? '',
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
        ]);

        return back()->with('success', 'Coordonnées de livraison mises à jour.');
    }

    public function updatePassword(PasswordUpdateRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => Hash::make($request->validated('password')),
        ]);

        return back()->with('success', 'Mot de passe modifié avec succès.');
    }
}
