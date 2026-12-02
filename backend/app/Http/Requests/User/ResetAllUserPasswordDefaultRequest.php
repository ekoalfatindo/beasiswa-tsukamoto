<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Reset massal seluruh akun ke kata sandi default. Konfirmasi literal
 * "RESET" mencegah aksi tidak sengaja karena dampaknya sangat luas.
 */
class ResetAllUserPasswordDefaultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermissionTo('user-reset-password') === true;
    }

    public function rules(): array
    {
        return [
            'confirmation' => ['required', 'string', 'in:RESET'],
        ];
    }

    public function messages(): array
    {
        return [
            'confirmation.required' => 'Konfirmasi wajib diisi.',
            'confirmation.in' => 'Ketik RESET untuk mengonfirmasi reset seluruh akun.',
        ];
    }
}
