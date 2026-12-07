<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->accessTo('karyawan') === 'kelola';
    }

    public function rules(): array
    {
        $employee = $this->route('employee');

        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\- ]+$/'],
            'address' => ['nullable', 'string', 'max:500'],
            'position' => ['required', 'string', 'max:100'],
            'join_date' => ['required', 'date'],
            'user_id' => ['nullable', 'integer', 'exists:users,id', Rule::unique('employees')->ignore($employee),
                function (string $attribute, mixed $value, \Closure $fail) use ($employee) {
                    $role = User::find($value)?->role;

                    if ((int) $value !== (int) $employee?->user_id && in_array($role, [Role::Direktur, Role::Komisaris], true)) {
                        $fail('Akun Direktur atau Komisaris tidak dapat ditautkan di sini.');
                    }
                }],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'max' => ':attribute terlalu panjang.',
            'date' => ':attribute bukan tanggal yang valid.',
            'regex' => 'Format :attribute tidak valid.',
            'integer' => ':attribute tidak valid.',
            'exists' => ':attribute tidak ditemukan.',
            'user_id.unique' => 'Akun tersebut sudah ditautkan ke karyawan lain.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Nama lengkap',
            'phone' => 'No. HP',
            'address' => 'Alamat',
            'position' => 'Jabatan',
            'join_date' => 'Tanggal bergabung',
            'user_id' => 'Akun login',
        ];
    }
}
