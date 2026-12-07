<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse|JsonResponse
    {
        $user = DB::transaction(function () use ($request) {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $user->fill($request->validated());

            if ($user->isDirty('email')) {
                $this->syncAcademicEmail($user);
                $user->email_verified_at = null;
            }

            $user->save();

            return $user;
        });

        if ($request->expectsJson()) {
            return response()->json($user->only('name', 'email'));
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    private function syncAcademicEmail(User $user): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! Schema::hasTable('seguridad.usuario')) {
            return;
        }

        $registry = DB::table('seguridad.usuario');
        $account = (clone $registry)->where('correo_institucional', $user->getOriginal('email'))
            ->lockForUpdate()->first(['id_usuario']);

        $emailInUse = (clone $registry)->whereRaw('lower(correo_institucional) = ?', [$user->email])
            ->when($account, fn ($query) => $query->where('id_usuario', '<>', $account->id_usuario))
            ->exists();

        if ($emailInUse) {
            throw ValidationException::withMessages(['email' => 'El correo ya está asociado a otra cuenta.']);
        }

        if ($account) {
            if (mb_strlen($user->email) > 190) {
                throw ValidationException::withMessages(['email' => 'El correo institucional debe tener como máximo 190 caracteres.']);
            }

            $registry->where('id_usuario', $account->id_usuario)->update(['correo_institucional' => $user->email]);
        }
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
