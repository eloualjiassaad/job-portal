<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function createCandidate(): View
    {
        return view('auth.register', [
            'role' => User::ROLE_CANDIDATE,
            'title' => 'Inscription candidat',
            'submitLabel' => 'Créer mon compte candidat',
            'action' => route('register.candidate.store'),
        ]);
    }

    public function storeCandidate(Request $request): RedirectResponse
    {
        return $this->store($request, User::ROLE_CANDIDATE);
    }

    public function createRecruiter(): View
    {
        return view('auth.register', [
            'role' => User::ROLE_RECRUITER,
            'title' => 'Inscription recruteur',
            'submitLabel' => 'Créer mon compte recruteur',
            'action' => route('register.recruiter.store'),
        ]);
    }

    public function storeRecruiter(Request $request): RedirectResponse
    {
        return $this->store($request, User::ROLE_RECRUITER);
    }

    private function store(Request $request, string $role): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $role,
            'password' => $validated['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        if ($role === User::ROLE_RECRUITER) {
            return redirect()
                ->route('company.edit')
                ->with('success', 'Votre compte a été créé. Complétez le profil de votre entreprise.');
        }

        return redirect()->route('home')->with('success', 'Votre compte a été créé.');
    }
}
