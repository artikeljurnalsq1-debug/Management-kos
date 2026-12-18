<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Kos;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('profile.edit', [
            'user' => $user,
            // Penyewa boleh memilih sendiri kos yang disewanya.
            'kosList' => $user->role === 'tenant'
                ? Kos::query()->with('owner:id,name')->orderBy('name')->get()
                : collect(),
        ]);
    }

    /**
     * Penyewa memilih sendiri kos yang disewanya. Data penghuni milik akun ini
     * ikut dipindahkan ke kos tersebut agar langsung terhubung.
     */
    public function updateKos(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->role === 'tenant', 403, 'Hanya penyewa yang dapat memilih kos.');

        $request->validate([
            'kos_id' => ['required', 'integer', 'exists:kos,id'],
        ]);

        $kosId = (int) $request->input('kos_id');

        $user->fill(['kos_id' => $kosId])->save();

        Tenant::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->update(['kos_id' => $kosId]);

        return Redirect::route('profile.edit')->with('status', 'kos-updated');
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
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
