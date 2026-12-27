<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Support\LugarDeAcesso;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /** Erros do mesmo lugar em 10 minutos, somando todas as contas (passo 73). Entrar certo não zera. */
    private const ERROS_POR_LUGAR = 30;

    private const SEGUNDOS_DO_LUGAR = 600;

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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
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
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        // A checagem do bloqueio só roda com a senha certa: senha errada não revela nada.
        $bloqueada = false;
        $entrou = Auth::attemptWhen(
            $this->only('email', 'password'),
            function (User $usuario) use (&$bloqueada) {
                $bloqueada = $usuario->estaBloqueado();

                return ! $bloqueada;
            },
            remember: true, // P44: sem a caixinha "lembrar de mim"; o app sempre lembra.
        );

        if (! $entrou) {
            RateLimiter::hit($this->throttleKey());
            RateLimiter::hit($this->chaveDoLugar(), self::SEGUNDOS_DO_LUGAR);

            throw ValidationException::withMessages([
                'email' => $bloqueada ? User::MENSAGEM_BLOQUEADA : trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        $barrada = match (true) {
            RateLimiter::tooManyAttempts($this->throttleKey(), 5) => $this->throttleKey(),
            RateLimiter::tooManyAttempts($this->chaveDoLugar(), self::ERROS_POR_LUGAR) => $this->chaveDoLugar(),
            default => null,
        };

        if (! $barrada) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($barrada);

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    private function chaveDoLugar(): string
    {
        return 'login-do-lugar|'.LugarDeAcesso::de($this);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.LugarDeAcesso::de($this));
    }
}
