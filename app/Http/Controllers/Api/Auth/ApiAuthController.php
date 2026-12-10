<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ApiAuthController extends Controller
{
    // ── POST /api/register ─────────────────────────────────────

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'phone'    => $request->phone,
        ]);

        $user->assignRole('taster');

        $token = $user->createToken($request->device_name ?? 'api')->plainTextToken;

        ActivityLog::logModel('registered', $user, 'New user registered');

        return response()->json([
            'message' => 'Registration successful.',
            'token'   => $token,
            'user'    => $this->userData($user),
        ], 201);
    }

    // ── POST /api/login ────────────────────────────────────────

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['These credentials do not match our records.'],
            ]);
        }

        $token = $user->createToken($request->device_name ?? 'api')->plainTextToken;

        ActivityLog::logModel('login', $user, 'User logged in');

        return response()->json([
            'message' => 'Login successful.',
            'token'   => $token,
            'user'    => $this->userData($user),
        ]);
    }

    // ── POST /api/logout ───────────────────────────────────────

    public function logout(Request $request): JsonResponse
    {
        ActivityLog::logModel('logout', $request->user(), 'User logged out');

        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    // ── POST /api/forgot-password ──────────────────────────────

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $status = Password::sendResetLink($request->only('email'));

        if ($status !== Password::RESET_LINK_SENT) {
            return response()->json(['message' => __($status)], 422);
        }

        ActivityLog::log('forgot_password', 'Password reset link requested for: ' . $request->email);

        return response()->json(['message' => 'Password reset link sent to your email.']);
    }

    // ── POST /api/reset-password ───────────────────────────────

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password'       => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                ActivityLog::logModel('password_reset', $user, 'Password was reset');
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json(['message' => __($status)], 422);
        }

        return response()->json(['message' => __($status)]);
    }

    // ── GET /api/me ────────────────────────────────────────────

    public function profile(Request $request): JsonResponse
    {
        return response()->json($this->userData($request->user()));
    }

    // ── PUT /api/me ────────────────────────────────────────────

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update($request->validated());

        ActivityLog::logModel('profile_updated', $user, 'User updated their profile');

        return response()->json([
            'message' => 'Profile updated.',
            'user'    => $this->userData($user->fresh()),
        ]);
    }

    // ── POST /api/change-password ──────────────────────────────

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $request->user()->updatePassword($request->password);

        return response()->json(['message' => 'Password changed successfully.']);
    }

    // ── Helper ─────────────────────────────────────────────────

    private function userData(User $user): array
    {
        return [
            'id'          => $user->id,
            'name'        => $user->name,
            'email'       => $user->email,
            'phone'       => $user->phone,
            'bio'         => $user->bio,
            'avatar'      => $user->avatar,
            'roles'       => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
            'created_at'  => $user->created_at?->toIso8601String(),
        ];
    }
}
