<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Reset satu akun ke kata sandi default. Administrator tetap harus mengetik
 * ulang email akun agar tidak salah target.
 */
class ResetUserPasswordDefaultRequest extends FormRequest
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

                    if (mb_strtolower(trim((string) $value)) !== mb_strtolower(trim($target->email))) {
                        $fail('Email konfirmasi tidak sesuai dengan akun yang akan direset.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'confirm_email.required' => 'Email konfirmasi wajib diisi.',
            'confirm_email.email' => 'Format email konfirmasi tidak valid.',
        ];
    }
}
