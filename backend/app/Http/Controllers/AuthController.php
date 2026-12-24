<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(LoginRequest $request): UserResource
    {
        // Sanctum only starts a session for requests that come from the React app.
        abort_unless($request->hasSession(), 400, 'Please log in from the web app.');

        if (! Auth::guard('web')->attempt($request->validated())) {
            // The same message for a wrong email or password, so it does not reveal who has an account.
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        // A new session ID after login prevents session fixation.
        $request->session()->regenerate();

        return new UserResource(Auth::guard('web')->user());
    }

    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}
