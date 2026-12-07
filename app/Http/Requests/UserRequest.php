<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $this->user()->accessTo('pengguna') === 'kelola'
            && (! $target || $this->user()->canManageAccount($target));
    }

    public function rules(): array
    {
        $target = $this->route('user');
        $roles = array_map(fn (Role $role) => $role->value, $this->user()->manageableRoles());

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($target)],
            'role' => ['required', Rule::in($roles)],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id', function (string $attribute, mixed $value, \Closure $fail) use ($target) {
                $owner = Employee::find($value)?->user_id;

                if ($owner && $owner !== $target?->id) {
                    $fail('Karyawan tersebut sudah memiliki akun.');
                }
            }],
            'password' => $target ? ['exclude'] : ['required', 'string', 'min:8'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah dipakai akun lain.',
            'role.in' => 'Anda tidak berwenang memberikan peran tersebut.',
            'min' => ':attribute minimal :min karakter.',
            'max' => ':attribute terlalu panjang.',
            'exists' => ':attribute tidak ditemukan.',
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'Nama', 'email' => 'Email', 'role' => 'Peran', 'employee_id' => 'Data karyawan', 'password' => 'Password awal'];
    }
}
