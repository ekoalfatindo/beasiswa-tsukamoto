<?php

declare(strict_types=1);

namespace App\Http\Requests\Mahasiswa;

use App\Models\Mahasiswa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMahasiswaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('mahasiswa'));
    }

    public function rules(): array
    {
        /** @var Mahasiswa $mahasiswa */
        $mahasiswa = $this->route('mahasiswa');

        return [
            'nama' => ['required', 'string', 'max:80'],
            'nama_pt' => ['required', 'string', 'max:120'],
            'nim' => [
                'required',
                'string',
                'max:30',
                Rule::unique('mahasiswas', 'nim')->ignore($mahasiswa->id),
            ],
            'alamat' => ['required', 'string', 'max:255'],
            'telp' => ['required', 'string', 'max:25', 'regex:/^[0-9+\-().\s]{6,25}$/'],
            'ipk' => ['required', 'numeric', 'between:0,4'],
            'penghasilan_ortu' => ['required', 'integer', 'min:0', 'max:999999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama mahasiswa wajib diisi.',
            'nama.max' => 'Nama mahasiswa maksimal 80 karakter.',
            'nama_pt.required' => 'Nama perguruan tinggi wajib diisi.',
            'nama_pt.max' => 'Nama perguruan tinggi maksimal 120 karakter.',
            'nim.required' => 'NIM wajib diisi.',
            'nim.unique' => 'NIM sudah terdaftar.',
            'alamat.required' => 'Alamat wajib diisi.',
            'alamat.max' => 'Alamat maksimal 255 karakter.',
            'telp.required' => 'Nomor telepon wajib diisi.',
            'telp.regex' => 'Nomor telepon tidak valid.',
            'ipk.required' => 'IPK wajib diisi.',
            'ipk.numeric' => 'IPK harus berupa angka.',
            'ipk.between' => 'IPK harus antara 0 dan 4.',
            'penghasilan_ortu.required' => 'Penghasilan orang tua wajib diisi.',
            'penghasilan_ortu.integer' => 'Penghasilan orang tua harus berupa angka bulat.',
            'penghasilan_ortu.min' => 'Penghasilan orang tua tidak boleh negatif.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_pt' => 'perguruan tinggi',
            'penghasilan_ortu' => 'penghasilan orang tua',
        ];
    }
}
