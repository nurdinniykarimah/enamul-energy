<?php

use App\Enums\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const TARGET_LOCATIONS = 10;
    private const TARGET_LEADERS = 10;
    private const TARGET_SUPERVISORS = 4;

    private const EXEMPT_EMAIL_ROLES = [
        'komisaris',
        'direktur',
        'admin',
        'keuangan',
    ];

    /**
     * Move non-executive accounts to Gmail and ensure ten managed work sites.
     * Each site receives one leader; one supervisor oversees up to three sites.
     * Newly-created account passwords are exported to private storage only.
     */
    public function up(): void
    {
        // Keep automated feature tests free from sample staff and credential files.
        if (app()->environment('testing')) {
            return;
        }

        if (! Schema::hasTable('users') || ! Schema::hasTable('employees')
            || ! Schema::hasTable('clients') || ! Schema::hasTable('work_locations')
            || ! Schema::hasTable('assignments')) {
            return;
        }

        $credentials = [];

        DB::transaction(function () use (&$credentials): void {
            $this->moveOperationalEmailsToGmail();

            $locations = $this->ensureTenLocations();
            if ($locations->isEmpty()) {
                return;
            }

            $supervisors = $this->ensureStaff(Role::Supervisor, self::TARGET_SUPERVISORS, $credentials);
            $leaders = $this->ensureStaff(Role::Leader, self::TARGET_LEADERS, $credentials);

            foreach ($locations->take(self::TARGET_LOCATIONS)->values() as $index => $location) {
                $leader = $leaders[$index];
                $supervisor = $supervisors[intdiv($index, 3)];

                // A leader is assigned to one primary location. Keep former
                // assignment rows as history rather than deleting them.
                DB::table('assignments')
                    ->where('employee_id', $leader->id)
                    ->where('status', 'aktif')
                    ->where('work_location_id', '!=', $location->id)
                    ->update([
                        'status' => 'selesai',
                        'end_date' => today()->subDay()->toDateString(),
                        'updated_at' => now(),
                    ]);

                $leaderAssignment = DB::table('assignments')
                    ->where('employee_id', $leader->id)
                    ->where('work_location_id', $location->id)
                    ->orderByDesc('id')
                    ->first();

                if ($leaderAssignment) {
                    DB::table('assignments')->where('id', $leaderAssignment->id)->update([
                        'leader_id' => $leader->id,
                        'supervisor_id' => $supervisor->id,
                        'start_date' => $leaderAssignment->start_date ?: $leader->join_date,
                        'end_date' => null,
                        'status' => 'aktif',
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('assignments')->insert([
                        'employee_id' => $leader->id,
                        'work_location_id' => $location->id,
                        'leader_id' => $leader->id,
                        'supervisor_id' => $supervisor->id,
                        'start_date' => $leader->join_date,
                        'end_date' => null,
                        'status' => 'aktif',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                // All currently active staff at this site report to the same
                // location leader and the supervisor for its 3-site group.
                DB::table('assignments')
                    ->where('work_location_id', $location->id)
                    ->where('status', 'aktif')
                    ->update([
                        'leader_id' => $leader->id,
                        'supervisor_id' => $supervisor->id,
                        'updated_at' => now(),
                    ]);
            }

            $this->writeCredentials($credentials);
        });
    }

    /** Do not roll back account emails, staffing, or operational assignments. */
    public function down(): void
    {
    }

    private function moveOperationalEmailsToGmail(): void
    {
        $used = [];

        foreach (DB::table('users')->orderBy('id')->get() as $user) {
            $email = strtolower(trim((string) $user->email));

            if (in_array($user->role, self::EXEMPT_EMAIL_ROLES, true)) {
                $used[$email] = true;
                continue;
            }

            $localPart = $this->emailLocalPart($email ?: 'pengguna-'.$user->id);
            $candidate = $this->uniqueGmail($localPart, (int) $user->id, $used);

            if ($candidate !== $user->email) {
                DB::table('users')->where('id', $user->id)->update([
                    'email' => $candidate,
                    'updated_at' => now(),
                ]);
            }

            $used[$candidate] = true;
        }
    }

    /** Create missing locations under existing clients; never delete old sites. */
    private function ensureTenLocations()
    {
        $locations = DB::table('work_locations')->orderBy('id')->get();
        $clients = DB::table('clients')->orderBy('id')->get();

        if ($locations->count() >= self::TARGET_LOCATIONS || $clients->isEmpty()) {
            return $locations;
        }

        $extraNames = [
            1 => 'Gedung Operasional Medan Kota',
            2 => 'Gedung Layanan Medan Johor',
            3 => 'Kantor Administrasi Pematangsiantar',
            4 => 'Pos Operasional Medan Petisah',
            5 => 'Gedung Pelayanan Tebing Tinggi',
            6 => 'Pusat Distribusi Lubuk Pakam',
            7 => 'Kantor Operasional Pematangsiantar',
            8 => 'Gudang Logistik Binjai',
            9 => 'Pos Layanan Stabat',
            10 => 'Gedung Pendukung Kabanjahe',
        ];

        for ($number = $locations->count() + 1; $number <= self::TARGET_LOCATIONS; $number++) {
            $client = $clients[($number - 1) % $clients->count()];
            $code = sprintf('LK-%03d', $number);

            while (DB::table('work_locations')->where('code', $code)->exists()) {
                $code = 'LK-'.Str::upper(Str::random(6));
            }

            DB::table('work_locations')->insert([
                'client_id' => $client->id,
                'code' => $code,
                'name' => $extraNames[$number] ?? 'Kantor Operasional Sumatera Utara',
                'address' => $client->address,
                'contact_name' => $client->contact_name,
                'latitude' => null,
                'longitude' => null,
                'radius_m' => 200,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return DB::table('work_locations')->orderBy('id')->get();
    }

    /** @return array<int, object> */
    private function ensureStaff(Role $role, int $target, array &$credentials): array
    {
        $needle = $role === Role::Supervisor ? 'supervisor' : 'leader';
        $staff = DB::table('employees as e')
            ->where('e.is_active', true)
            ->where(function ($query) use ($needle, $role) {
                $query->whereRaw('LOWER(e.position) LIKE ?', ['%'.$needle.'%'])
                    ->orWhereExists(fn ($accounts) => $accounts->selectRaw('1')
                        ->from('users as u')
                        ->whereColumn('u.id', 'e.user_id')
                        ->where('u.role', $role->value));

                if ($role === Role::Supervisor) {
                    $query->orWhereRaw('LOWER(e.position) LIKE ?', ['%spv%']);
                }
            })
            ->orderBy('e.id')
            ->limit($target)
            ->get();

        $prefix = $role === Role::Supervisor ? 'Supervisor Lapangan' : 'Leader Lapangan';
        $namePool = $role === Role::Supervisor
            ? ['Fauzi Harahap', 'Rizal Firmansyah', 'Dedi Syahputra', 'Irwan Nasution']
            : ['Fikri Ramadhan', 'Naufal Akbar', 'Rangga Pratama', 'Aditya Saputra', 'Ilham Maulana', 'Fauzan Alfarizi', 'Reza Fahlevi', 'Yoga Pratama', 'Rafi Hidayat', 'Ardiansyah Putra'];
        $nameIndex = 0;

        while ($staff->count() < $target) {
            do {
                $name = $namePool[$nameIndex] ?? null;
                $nameIndex++;
                if ($name === null) {
                    throw new \RuntimeException('Daftar nama simulasi untuk '.$prefix.' tidak mencukupi. Tambahkan nama orang yang valid pada migration.');
                }
            } while (DB::table('employees')->where('name', $name)->exists());

            $employeeId = DB::table('employees')->insertGetId([
                'user_id' => null,
                'employee_code' => $this->nextEmployeeCode(),
                'name' => $name,
                'phone' => null,
                'address' => null,
                'position' => $prefix,
                'join_date' => today()->toDateString(),
                'is_active' => true,
                'employment_status' => 'active',
                'status_effective_date' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $staff->push(DB::table('employees')->where('id', $employeeId)->first());
        }

        foreach ($staff as $employee) {
            $this->ensureStaffAccount($employee, $role, $credentials);
        }

        return $staff->values()->all();
    }

    private function ensureStaffAccount(object $employee, Role $role, array &$credentials): void
    {
        $user = $employee->user_id
            ? DB::table('users')->where('id', $employee->user_id)->first()
            : null;

        if (! $user) {
            $user = DB::table('users as u')
                ->where('u.role', $role->value)
                ->where('u.name', $employee->name)
                ->whereNotExists(fn ($query) => $query->selectRaw('1')
                    ->from('employees as linked')
                    ->whereColumn('linked.user_id', 'u.id'))
                ->orderBy('u.id')
                ->first();
        }

        if ($user) {
            DB::table('employees')->where('id', $employee->id)->update([
                'user_id' => $user->id,
                'updated_at' => now(),
            ]);

            DB::table('users')->where('id', $user->id)->update([
                'name' => $employee->name,
                'role' => $role->value,
                'approval_status' => 'approved',
                'updated_at' => now(),
            ]);

            $this->ensureExistingUserUsesGmail((int) $user->id, (string) $user->email);

            return;
        }

        $plainPassword = Str::password(24);
        $email = $this->uniqueGmail($this->emailLocalPart($employee->name), null, []);
        $userId = DB::table('users')->insertGetId([
            'name' => $employee->name,
            'email' => $email,
            'password' => Hash::make($plainPassword),
            'role' => $role->value,
            'is_active' => true,
            'must_change_password' => true,
            'approval_status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('employees')->where('id', $employee->id)->update([
            'user_id' => $userId,
            'updated_at' => now(),
        ]);

        $credentials[] = [
            'name' => $employee->name,
            'email' => $email,
            'role' => $role->label(),
            'password' => $plainPassword,
        ];
    }

    private function ensureExistingUserUsesGmail(int $userId, string $currentEmail): void
    {
        if (Str::endsWith(Str::lower($currentEmail), '@gmail.com')) {
            return;
        }

        $email = $this->uniqueGmail($this->emailLocalPart($currentEmail), $userId, []);
        DB::table('users')->where('id', $userId)->update([
            'email' => $email,
            'updated_at' => now(),
        ]);
    }

    private function nextEmployeeCode(): string
    {
        $year = (int) today()->format('Y');
        $lastCode = DB::table('employees')
            ->where('employee_code', 'like', sprintf('EE-%d-%%', $year))
            ->max('employee_code');
        $number = (int) substr((string) $lastCode, -4);

        do {
            $number++;
            $code = sprintf('EE-%d-%04d', $year, $number);
        } while (DB::table('employees')->where('employee_code', $code)->exists());

        return $code;
    }

    private function emailLocalPart(string $value): string
    {
        $localPart = Str::before(trim($value), '@');
        $slug = Str::slug($localPart, '.');

        return $slug !== '' ? $slug : 'pengguna';
    }

    private function uniqueGmail(string $localPart, ?int $ignoreUserId, array $used): string
    {
        $base = $this->emailLocalPart($localPart);
        $candidate = $base.'@gmail.com';
        $taken = fn (string $email): bool => isset($used[$email]) || DB::table('users')
            ->where('email', $email)
            ->when($ignoreUserId, fn ($query) => $query->where('id', '!=', $ignoreUserId))
            ->exists();

        if ($taken($candidate)) {
            $suffix = $ignoreUserId ? (string) $ignoreUserId : Str::lower(Str::random(5));
            $candidate = $base.'.'.$suffix.'@gmail.com';

            while ($taken($candidate)) {
                $suffix .= Str::lower(Str::random(3));
                $candidate = $base.'.'.$suffix.'@gmail.com';
            }
        }

        return $candidate;
    }

    private function writeCredentials(array $credentials): void
    {
        if ($credentials === []) {
            return;
        }

        $directory = storage_path('app/private');
        if (! is_dir($directory)) {
            mkdir($directory, 0700, true);
        }

        $path = $directory.DIRECTORY_SEPARATOR.'akun-tambahan-lokasi.csv';
        $handle = fopen($path, 'wb');

        if ($handle === false) {
            throw new RuntimeException('Tidak dapat membuat daftar akun tambahan di storage/app/private.');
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
