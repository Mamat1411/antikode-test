<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        private User $user,
        private PointTransactionService $pointTransactionService,
    ) {}

    public function register(array $request): User
    {
        $hashedPassword = bcrypt($request['password']);
        $request['password'] = $hashedPassword;
        $emailVerifiedAt = now();
        $request['email_verified_at'] = $emailVerifiedAt;

        return DB::transaction(function () use ($request): User {
            $user = $this->user->create($request);
            $this->pointTransactionService->topUp($user, PointTransactionService::REGISTRATION_BONUS);

            return $user;
        });

    }

    public function login(array $credentials): string
    {
        if (! Auth::once($credentials) || Auth::user()->role !== 'user') {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        return Auth::user()->createToken('api')->plainTextToken;
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()->delete();
    }
}
