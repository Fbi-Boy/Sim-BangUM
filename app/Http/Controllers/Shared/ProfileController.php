<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $isFirstTime = $user->must_complete_profile;
        $oldPhoto = $user->photo_path;
        $data = Arr::except($request->validated(), 'photo') + ['must_complete_profile' => false];
        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('profile-photos/'.$user->id, 'local');
        }

        $user->update($data);
        if ($oldPhoto && $user->wasChanged('photo_path')) {
            Storage::disk('local')->delete($oldPhoto);
        }
        // Isi data pribadi tidak disalin ke log, cukup siapa dan kapan.
        ActivityLogger::log('user.profile-updated', $user, $user->name);

        return $isFirstTime
            ? redirect()->route('dashboard')
            : redirect()->route('profile.edit')->with('success', 'Profil disimpan.');
    }

    /** Foto disimpan di disk privat: hanya pemilik akun dan Super Admin yang bisa membukanya. */
    public function photo(Request $request, User $user): StreamedResponse
    {
        abort_unless($user->is($request->user()) || $request->user()->hasRole('super_admin'), 403);
        abort_unless($user->photo_path && Storage::disk('local')->exists($user->photo_path), 404);

        return Storage::disk('local')->response($user->photo_path);
    }
}
