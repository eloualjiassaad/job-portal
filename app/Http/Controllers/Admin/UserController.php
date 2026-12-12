<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::orderBy('last_name')
                ->orderBy('first_name')
                ->get(),
        ]);
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'string', Rule::in(User::ROLES)],
        ], [], [
            'first_name' => 'prénom',
            'last_name' => 'nom',
            'email' => 'adresse e-mail',
            'phone' => 'téléphone',
            'role' => 'rôle',
        ]);

        if ($user->is($request->user()) && $validated['role'] !== User::ROLE_ADMIN) {
            throw ValidationException::withMessages([
                'role' => 'Vous ne pouvez pas retirer votre propre rôle administrateur.',
            ]);
        }

        $user->update($validated);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Les informations de l’utilisateur ont été mises à jour.');
    }

    public function activate(User $user): RedirectResponse
    {
        if ($user->isActive()) {
            return $this->redirectToIndexWithError('Ce compte est déjà actif.');
        }

        $user->is_active = true;
        $user->save();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Le compte utilisateur a été activé.');
    }

    public function deactivate(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return $this->redirectToIndexWithError('Vous ne pouvez pas désactiver votre propre compte.');
        }

        if (! $user->isActive()) {
            return $this->redirectToIndexWithError('Ce compte est déjà désactivé.');
        }

        $user->is_active = false;
        $user->save();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Le compte utilisateur a été désactivé.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return $this->redirectToIndexWithError('Vous ne pouvez pas supprimer votre propre compte.');
        }

        if ($user->hasApplicationsForCompanyOffers()) {
            return $this->redirectToIndexWithError('Ce compte ne peut pas être supprimé : les offres de son entreprise ont déjà reçu des candidatures.');
        }

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Le compte utilisateur a été supprimé.');
    }

    private function redirectToIndexWithError(string $message): RedirectResponse
    {
        return redirect()
            ->route('admin.users.index')
            ->with('error', $message);
    }
}
