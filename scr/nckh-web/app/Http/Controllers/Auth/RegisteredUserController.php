<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegistrationRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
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

        $data = $request->validated();

        $user = new User();
        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->password = Hash::make($data['password']);
        $user->role = $role;
        if ($role === UserRole::Student) {
            $user->student_code = $data['student_code'];
            $user->class_name = $data['class_name'];
        }

        try {
            $user->save();
        } catch (UniqueConstraintViolationException $exception) {
            $detail = $exception->errorInfo[2] ?? '';
            if ($role === UserRole::Student && (str_ends_with($detail, "users_student_code_unique'")
                || str_ends_with($detail, 'users.student_code'))) {
                throw ValidationException::withMessages([
                    'student_code' => RegistrationRequest::DUPLICATE_STUDENT_CODE,
                ]);
            }

            throw $exception;
        }

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('verification.notice');
    }
}
