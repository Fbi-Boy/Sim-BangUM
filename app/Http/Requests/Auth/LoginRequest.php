<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /** Percobaan gagal per akun dari satu alamat IP. */
    private const MAX_PER_ACCOUNT = 5;

    /** Percobaan gagal per alamat IP, untuk menahan tebakan ke banyak akun sekaligus. */
    private const MAX_PER_IP = 30;

    private const LOCK_SECONDS = 300;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only('email', 'password') + ['deactivated_at' => null], $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey(), self::LOCK_SECONDS);
            RateLimiter::hit($this->ipKey(), self::LOCK_SECONDS);

            throw ValidationException::withMessages([
                'email' => 'Email atau password salah.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        $lockedKey = match (true) {
            RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_PER_ACCOUNT) => $this->throttleKey(),
            RateLimiter::tooManyAttempts($this->ipKey(), self::MAX_PER_IP) => $this->ipKey(),
            default => null,
        };
        if ($lockedKey === null) {
            return;
        }

        // Cukup dicatat sekali per masa kunci supaya log tidak dibanjiri.
        if (RateLimiter::attempt('logged|'.$lockedKey, 1, fn () => true, self::LOCK_SECONDS)) {
            event(new Lockout($this));
        }

        throw ValidationException::withMessages([
            'email' => 'Terlalu banyak percobaan gagal. Coba lagi dalam '.ceil(RateLimiter::availableIn($lockedKey) / 60).' menit.',
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }

    private function ipKey(): string
    {
        return 'login-ip|'.$this->ip();
    }
}
