<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Show the authenticated user's profile and security credentials page.
     */
    public function edit(): View
    {
        $user = auth()->user()->load('roles');
        return view('profile.edit', compact('user'));
    }

    /**
     * Update the authenticated user's profile details and optional password.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
        ];

        if ($request->filled('password')) {
            $rules['current_password'] = ['required', 'current_password'];
            $rules['password'] = ['required', 'string', 'min:8', 'confirmed'];
        }

        $validated = $request->validate($rules);

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        $uploadedPhoto = $request->file('photo') ?? $request->file('avatar');
        if ($uploadedPhoto) {
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            $user->avatar = $uploadedPhoto->store('avatars', 'public');
        } elseif ($request->boolean('remove_photo')) {
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            $user->avatar = null;
        }

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return redirect()->route('profile.edit')
            ->with('success', 'Your profile and security credentials have been updated successfully.');
    }

    /**
     * Persist user's chosen dynamic visual design style in server session.
     */
    public function updateStyle(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'style' => ['required', 'string', 'in:classic,glass,clay,bento,swiss'],
        ]);

        session()->put('erp_style', $validated['style']);

        return response()->json([
            'status' => 'success',
            'style' => $validated['style'],
        ]);
    }
}
