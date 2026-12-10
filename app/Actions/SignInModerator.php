<?php

namespace App\Actions;

use App\Enums\Role;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

final class SignInModerator
{
    public function execute(string $login, string $password, string $ip): void
    {
        $phone = Phone::normalize($login);
        $identifier = $phone ?? mb_strtolower(trim($login));
        $key = 'signin:'.hash('sha256', $identifier.'|'.$ip);

        Cache::lock($key.':mutex', 30)->block(10, function () use ($phone, $identifier, $password, $key) {
            $limit = config('adverts.login_attempts');
            $seconds = config('adverts.login_lock_seconds');
            $lockKey = $key.':blocked';

            if (RateLimiter::tooManyAttempts($lockKey, 1)) {
                $wait = RateLimiter::availableIn($lockKey);
                $this->fail(sprintf('Слишком много попыток. Повторите через %d мин %02d с.', intdiv($wait, 60), $wait % 60));
            }

            $user = User::query()->where($phone !== null ? 'phone' : 'email', $identifier)->first();
            $hash = $user?->password ?? '$2y$12$RD6NeyNqYol9IrfG0Xe5Hu3W4MuHYpcFt0Qorx5mhaeSTQ2LtCQia';
            try {
                $valid = Hash::check($password, $hash);
            } catch (\ValueError) {
                $valid = false;
            }

            if (! $valid || $user?->role !== Role::Moderator) {
                if (RateLimiter::hit($key, $seconds) >= $limit) {
                    RateLimiter::hit($lockKey, $seconds);
                    RateLimiter::clear($key);
                }

                $this->fail(LoginRequest::INVALID);
            }

            RateLimiter::clear($key);
            Auth::login($user);
        });
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['login' => $message]);
    }
}
