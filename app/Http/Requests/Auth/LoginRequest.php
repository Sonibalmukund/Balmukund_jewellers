<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ];
    }

    public function authenticate(string $portal): void
    {
        $this->ensureIsNotRateLimited($portal);

        $authenticated = Auth::attempt([
            'email' => $this->string('email')->toString(),
            'password' => $this->string('password')->toString(),
            'role' => $portal,
        ], $this->boolean('remember'));

        if (! $authenticated || ($portal === 'customer' && ! Auth::user()?->customer()->exists())) {
            Auth::logout();
            RateLimiter::hit($this->throttleKey($portal));

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey($portal));
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim((string) $this->email))]);
    }

    private function ensureIsNotRateLimited(string $portal): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey($portal), 5)) {
            return;
        }

        event(new Lockout($this));
        $seconds = RateLimiter::availableIn($this->throttleKey($portal));

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', ['seconds' => $seconds, 'minutes' => ceil($seconds / 60)]),
        ]);
    }

    private function throttleKey(string $portal): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$portal.'|'.$this->ip());
    }
}
