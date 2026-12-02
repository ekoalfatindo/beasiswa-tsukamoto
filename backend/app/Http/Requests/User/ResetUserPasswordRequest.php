<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Reset kata sandi oleh administrator. `confirm_email` memastikan admin
 * mengetik ulang email akun yang dipilih agar tidak salah target (anti-IDOR
 * dan anti salah akun).
 */
class ResetUserPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $target instanceof User
            && $this->user()?->can('resetPassword', $target) === true;
    }

    public function rules(): array
    {
        $target = $this->route('user');

        return [
            'confirm_email' => [
                'required',
                'string',
                'email',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail) use ($target): void {
                    if (! $target instanceof User) {
                        $fail('Akun yang akan direset tidak valid.');

                        return;
                    }

                    $expected = mb_strtolower(trim($target->email));
                    $actual = mb_strtolower(trim((string) $value));

                    if ($actual !== $expected) {
                        $fail('Email konfirmasi tidak sesuai dengan akun yang akan direset.');
                    }
                },
            ],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    public function messages(): array
    {
        return [
            'confirm_email.required' => 'Email konfirmasi wajib diisi.',
            'confirm_email.email' => 'Format email konfirmasi tidak valid.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.letters' => 'Kata sandi harus memuat huruf.',
            'password.numbers' => 'Kata sandi harus memuat angka.',
        ];
    }
}
