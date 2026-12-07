<?php

use App\Enums\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const EMAIL_DOMAIN = 'enamulenergyutama.com';

    /**
     * Align all employee accounts with the employee master data.
     * New passwords are exported to storage/app/private, never to public/.
     */
    public function up(): void
    {
        // Feature tests use a clean in-memory database and must not create real
        // company accounts or write credential files.
        if (app()->environment('testing')) {
            return;
        }

        if (! Schema::hasTable('employees') || ! Schema::hasTable('users')) {
            return;
        }

        $credentials = [];

        DB::transaction(function () use (&$credentials) {
            $usedEmails = $this->normalizeExistingAccounts($credentials);

            foreach (DB::table('employees')->orderBy('id')->get() as $employee) {
                [$role, $name] = $this->roleAndName($employee->position, $employee->name);

                // The employee master name remains the factual employee identity.
                // Only the linked login account uses the requested role-holder name.

                $user = $employee->user_id
                    ? DB::table('users')->where('id', $employee->user_id)->first()
                    : $this->findUnlinkedRoleAccount($role);

                if (! $user) {
                    $plainPassword = Str::password(24);
                    $email = $this->uniqueEmail($this->emailLocalPart($name), null, $usedEmails);
                    $userId = DB::table('users')->insertGetId([
                        'name' => $name,
                        'email' => $email,
                        'password' => Hash::make($plainPassword),
                        'role' => $role,
                        'is_active' => (bool) $employee->is_active,
                        'must_change_password' => true,
                        'approval_status' => 'approved',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    DB::table('employees')->where('id', $employee->id)->update([
                        'user_id' => $userId,
                        'updated_at' => now(),
                    ]);

                    $usedEmails[$email] = true;
                    $credentials[] = [
                        'name' => $name,
                        'email' => $email,
                        'role' => Role::from($role)->label(),
                        'password' => $plainPassword,
                    ];

                    continue;
                }

                if (! $employee->user_id) {
                    DB::table('employees')->where('id', $employee->id)->update([
                        'user_id' => $user->id,
                        'updated_at' => now(),
                    ]);
                }

                DB::table('users')->where('id', $user->id)->update([
                    'name' => $name,
                    'role' => $role,
                    'is_active' => (bool) $employee->is_active ? (bool) $user->is_active : false,
                    'approval_status' => 'approved',
                    'updated_at' => now(),
                ]);
            }

            // The commissioner is an account-level role, not an employee record.
            $commissioner = DB::table('users')->where('role', Role::Komisaris->value)->orderBy('id')->first();

            if ($commissioner) {
                $commissionerUsedEmails = $usedEmails;
                unset($commissionerUsedEmails[$commissioner->email]);
                $commissionerEmail = $this->uniqueEmail('komisaris', (int) $commissioner->id, $commissionerUsedEmails);

                DB::table('users')->where('id', $commissioner->id)->update([
                    'name' => 'Fadhillah',
                    'email' => $commissionerEmail,
                    'approval_status' => 'approved',
                    'updated_at' => now(),
                ]);

                foreach ($credentials as &$credential) {
                    if ($credential['email'] === $commissioner->email) {
                        $credential['name'] = 'Fadhillah';
                        $credential['email'] = $commissionerEmail;
                        $credential['role'] = Role::Komisaris->label();
                    }
                }
                unset($credential);
            } else {
                $plainPassword = Str::password(24);
                $email = $this->uniqueEmail('komisaris', null, $usedEmails);
                DB::table('users')->insert([
                    'name' => 'Fadhillah',
                    'email' => $email,
                    'password' => Hash::make($plainPassword),
                    'role' => Role::Komisaris->value,
                    'is_active' => true,
                    'must_change_password' => true,
                    'approval_status' => 'approved',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $credentials[] = [
                    'name' => 'Fadhillah',
                    'email' => $email,
                    'role' => Role::Komisaris->label(),
                    'password' => $plainPassword,
                ];
            }

            // Keep even non-employee and pending accounts on the company domain.
            // normalizeExistingAccounts() handles all records already present.
            // Write credentials before committing so a filesystem failure does
            // not leave newly-created users without a recoverable password list.
            $this->writeInitialCredentials($credentials);
        });
    }

    /**
     * Data/account migration is intentionally not reversed: deleting newly
     * created credentials or reverting employee names on rollback is unsafe.
     */
    public function down(): void
    {
    }

    private function normalizeExistingAccounts(array &$credentials): array
    {
        $usedEmails = [];

        foreach (DB::table('users')->orderBy('id')->get() as $user) {
            $localPart = $this->emailLocalPart($user->email ?: 'pengguna-'.$user->id);
            $email = $this->uniqueEmail($localPart, (int) $user->id, $usedEmails);
            $updates = [];

            if ($email !== $user->email) {
                $updates['email'] = $email;
            }

            $password = (string) $user->password;
            $passwordInfo = password_get_info($password);
            $algorithm = $passwordInfo['algoName'] ?? 'unknown';

            if ($algorithm !== 'bcrypt') {
                // Plain text legacy passwords can safely be hashed without
                // changing what the employee types. Unsupported hash formats
                // receive a fresh temporary password instead.
                if ($algorithm === 'unknown' && $password !== '') {
                    $updates['password'] = Hash::make($password);
                } else {
                    $plainPassword = Str::password(24);
                    $updates['password'] = Hash::make($plainPassword);
                    $updates['must_change_password'] = true;
                    $credentials[] = [
                        'name' => $user->name,
                        'email' => $email,
                        'role' => Role::tryFrom($user->role)?->label() ?? 'Pengguna',
                        'password' => $plainPassword,
                    ];
                }

                $updates['must_change_password'] = true;
            }

            if ($updates) {
                $updates['updated_at'] = now();
                DB::table('users')->where('id', $user->id)->update($updates);
            }

            $usedEmails[$email] = true;
        }

        return $usedEmails;
    }


    private function findUnlinkedRoleAccount(string $role): ?object
    {
        $preferredEmail = match ($role) {
            Role::Komisaris->value => 'komisaris',
            Role::Direktur->value => 'direktur',
            Role::Admin->value => 'admin',
            Role::Keuangan->value => 'keuangan',
            Role::Supervisor->value => 'supervisor',
            Role::Leader->value => 'leader',
            Role::Karyawan->value => 'karyawan',
            default => null,
        };

        if ($preferredEmail === null) {
            return null;
        }

        return DB::table('users as u')
            ->where('u.role', $role)
            ->where('u.email', 'like', $preferredEmail.'@%')
            ->whereNotExists(fn ($query) => $query->selectRaw('1')
                ->from('employees as e')
                ->whereColumn('e.user_id', 'u.id'))
            ->orderBy('u.id')
            ->first();
    }

    private function roleAndName(string $position, string $currentName): array
    {
        $position = Str::lower(trim($position));

        if (Str::contains($position, 'komisaris')) {
            return [Role::Komisaris->value, 'Fadhillah'];
        }

        if (Str::contains($position, 'direktur')) {
            return [Role::Direktur->value, 'M. Syaiful Saleh'];
        }

        if (Str::contains($position, 'administrasi')) {
            return [Role::Admin->value, 'Sintia'];
        }

        if (Str::contains($position, 'keuangan')) {
            return [Role::Keuangan->value, 'Syahfurah Syaiful'];
        }

        if (Str::contains($position, 'supervisor') || Str::contains($position, 'spv')) {
            return [Role::Supervisor->value, $currentName];
        }

        if (Str::contains($position, 'leader')) {
            return [Role::Leader->value, $currentName];
        }

        return [Role::Karyawan->value, $currentName];
    }

    private function emailLocalPart(string $value): string
    {
        $localPart = Str::before(trim($value), '@');
        $localPart = Str::slug($localPart, '.');

        return $localPart !== '' ? $localPart : 'pengguna';
    }

    private function uniqueEmail(string $localPart, ?int $ignoreUserId, array $usedEmails): string
    {
        $base = $this->emailLocalPart($localPart);
        $candidate = $base.'@'.self::EMAIL_DOMAIN;
        $taken = fn (string $email) => isset($usedEmails[$email]) || DB::table('users')
            ->where('email', $email)
            ->when($ignoreUserId, fn ($query) => $query->where('id', '!=', $ignoreUserId))
            ->exists();

        if ($taken($candidate)) {
            $suffix = $ignoreUserId ? (string) $ignoreUserId : Str::lower(Str::random(5));
            $candidate = $base.'.'.$suffix.'@'.self::EMAIL_DOMAIN;

            while ($taken($candidate)) {
                $suffix .= Str::lower(Str::random(3));
                $candidate = $base.'.'.$suffix.'@'.self::EMAIL_DOMAIN;
            }
        }

        return $candidate;
    }

    private function writeInitialCredentials(array $credentials): void
    {
        if ($credentials === []) {
            return;
        }

        $directory = storage_path('app/private');

        if (! is_dir($directory)) {
            mkdir($directory, 0700, true);
        }

        $path = $directory.DIRECTORY_SEPARATOR.'akun-awal-karyawan.csv';
        $handle = fopen($path, 'wb');

        if ($handle === false) {
            throw new RuntimeException('Tidak dapat membuat file kredensial awal di storage/app/private.');
        }

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, ['Nama', 'Email', 'Peran', 'Password sementara'], ';');

        foreach ($credentials as $credential) {
            fputcsv($handle, [
                $credential['name'],
                $credential['email'],
                $credential['role'],
                $credential['password'],
            ], ';');
        }

        fclose($handle);
        @chmod($path, 0600);
    }
};
