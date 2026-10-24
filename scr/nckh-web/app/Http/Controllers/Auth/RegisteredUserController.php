<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegistrationRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function createStudent(Request $request): View|RedirectResponse
    {
        return $this->create($request, UserRole::Student);
    }

    public function createLecturer(Request $request): View|RedirectResponse
    {
        return $this->create($request, UserRole::Lecturer);
    }

    public function storeStudent(RegistrationRequest $request): RedirectResponse
    {
        return $this->store($request, UserRole::Student);
    }

    public function storeLecturer(RegistrationRequest $request): RedirectResponse
    {
        return $this->store($request, UserRole::Lecturer);
    }

    private function create(Request $request, UserRole $role): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('home');
        }

        return view('auth.register', ['role' => $role]);
    }

    private function store(RegistrationRequest $request, UserRole $role): RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('home');
        }

        $data = $request->safe()->only(['name', 'email', 'password']);

        $user = new User();
        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->password = Hash::make($data['password']);
        $user->role = $role;
        $user->save();

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('verification.notice');
    }
}
