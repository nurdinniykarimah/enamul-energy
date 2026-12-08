<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * A large deterministic pool of natural Indonesian names for demo-only
     * placeholder records. Names are checked against BOTH users and employees
     * before use, so existing staff names are never overwritten or duplicated.
     * The Cartesian product provides thousands of combinations instead of a
     * short fixed list that can run out in an established demo database.
     */
    private const GIVEN_NAMES = [
        'Fauzi', 'Rizal', 'Dedi', 'Irwan', 'Fikri', 'Naufal', 'Rangga', 'Aditya',
        'Ilham', 'Fauzan', 'Reza', 'Yoga', 'Rafi', 'Ardiansyah', 'Farhan', 'Bima',
        'Bagas', 'Aldi', 'Arif', 'Andika', 'Bayu', 'Galih', 'Hafiz', 'Hendra',
        'Iqbal', 'Rahmat', 'Rian', 'Rio', 'Tegar', 'Wahyu', 'Zaki', 'Yudha',
        'Fadhil', 'Syahrul', 'Fathir', 'Nanda', 'Agung', 'Arman', 'Doni', 'Eko',
        'Guntur', 'Jefri', 'Lukman', 'Maulana', 'Robby', 'Satria', 'Taufik', 'Alif',
        'Aulia', 'Nadia', 'Nabila', 'Aisyah', 'Putri', 'Dinda', 'Annisa', 'Intan',
        'Kartika', 'Melati', 'Safira', 'Salsabila', 'Tiara', 'Vina', 'Yuni', 'Zahra',
    ];

    private const FAMILY_NAMES = [
        'Harahap', 'Nasution', 'Siregar', 'Simanjuntak', 'Situmorang', 'Hutagalung',
        'Lubis', 'Pane', 'Hasibuan', 'Pasaribu', 'Siagian', 'Manurung', 'Ginting',
        'Tarigan', 'Sembiring', 'Sinaga', 'Pakpahan', 'Marpaung', 'Tampubolon',
        'Hutasoit', 'Simbolon', 'Daulay', 'Pulungan', 'Ritonga', 'Rambe', 'Batubara',
        'Matondang', 'Pohan', 'Saragih', 'Damanik', 'Purba', 'Sitorus', 'Tanjung',
        'Syahputra', 'Firmansyah', 'Pratama', 'Saputra', 'Hidayat', 'Setiawan',
        'Wijaya', 'Putra', 'Nugraha', 'Permana', 'Kurniawan', 'Maulana', 'Akbar',
        'Ananda', 'Fadillah', 'Ramadhan', 'Purnama', 'Kusuma', 'Mahendra', 'Permadi',
        'Prawira', 'Wibowo', 'Santoso', 'Gunawan', 'Prasetyo', 'Utama', 'Mulyadi',
        'Situmorang', 'Panjaitan', 'Simatupang', 'Lumbantoruan', 'Lumbanraja',
        'Sinambela', 'Samosir', 'Munte', 'Saragih', 'Sihombing', 'Panggabean',
    ];

    private const PREFERRED_PENDING_NAMES = [
        'Farhan Akbar',
        'Nabila Azzahra',
        'Nadia Putri',
        'Rafi Maulana',
        'Aisyah Ramadhani',
        'Fajar Nugraha',
    ];

    private const LOCATION_NAMES = [
        'LK-001' => 'Gedung Operasional Medan Kota',
        'LK-002' => 'Gedung Layanan Medan Johor',
        'LK-003' => 'Kantor Administrasi Pematangsiantar',
        'LK-004' => 'Pos Operasional Medan Petisah',
        'LK-005' => 'Gedung Pelayanan Tebing Tinggi',
        'LK-006' => 'Pusat Distribusi Lubuk Pakam',
        'LK-007' => 'Kantor Operasional Pematangsiantar',
        'LK-008' => 'Gudang Logistik Binjai',
        'LK-009' => 'Pos Layanan Stabat',
        'LK-010' => 'Gedung Pendukung Kabanjahe',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('employees') || ! Schema::hasTable('users')) {
            return;
        }

        $renamed = [];

        DB::transaction(function () use (&$renamed): void {
            $this->renamePlaceholderEmployees($renamed);
            $this->renamePendingApplicants($renamed);
            $this->renameGenericLocationNames();
            $this->updateCredentialsFile($renamed);
        });
    }

    /** Do not restore placeholder labels when rolling back a data-cleanup migration. */
    public function down(): void
    {
    }

    private function renamePlaceholderEmployees(array &$renamed): void
    {
        $counters = ['supervisor' => 0, 'leader' => 0];

        foreach (DB::table('employees')->orderBy('id')->get() as $employee) {
            if (! $this->isStaffPlaceholder((string) $employee->name)) {
                continue;
            }

            $user = $employee->user_id
                ? DB::table('users')->where('id', $employee->user_id)->first()
                : null;
            $role = $this->staffRole((string) $employee->name, (string) $employee->position, $user->role ?? null);

            if (! in_array($role, ['supervisor', 'leader'], true)) {
                continue;
            }

            $newName = $this->nextAvailableName($counters[$role]);
            $counters[$role]++;

            DB::table('employees')->where('id', $employee->id)->update([
                'name' => $newName,
                'updated_at' => now(),
            ]);

            if ($user) {
                DB::table('users')->where('id', $user->id)->update([
                    'name' => $newName,
                    'updated_at' => now(),
                ]);
            } else {
                $matchingUser = DB::table('users')
                    ->where('name', $employee->name)
                    ->where('role', $role)
                    ->orderBy('id')
                    ->first();

                if ($matchingUser) {
                    DB::table('users')->where('id', $matchingUser->id)->update([
                        'name' => $newName,
                        'updated_at' => now(),
                    ]);
                }
            }

            $renamed[(string) $employee->name] = $newName;
        }

        // Catch standalone user records with generic supervisor/leader labels too.
        foreach (DB::table('users')->orderBy('id')->get() as $user) {
            if (! $this->isStaffPlaceholder((string) $user->name)) {
                continue;
            }

            $role = $this->staffRole((string) $user->name, '', (string) $user->role);
            if (! in_array($role, ['supervisor', 'leader'], true)) {
                continue;
            }

            $linkedEmployee = DB::table('employees')->where('user_id', $user->id)->first();
            if ($linkedEmployee && ! $this->isStaffPlaceholder((string) $linkedEmployee->name)) {
                // Prefer the person's existing master-data name over inventing
                // a second display name for an account that is already linked.
                $newName = (string) $linkedEmployee->name;
            } else {
                $newName = $this->nextAvailableName($counters[$role]);
                $counters[$role]++;

                if ($linkedEmployee) {
                    DB::table('employees')->where('id', $linkedEmployee->id)->update([
                        'name' => $newName,
                        'updated_at' => now(),
                    ]);
                }
            }

            DB::table('users')->where('id', $user->id)->update([
                'name' => $newName,
                'updated_at' => now(),
            ]);
            $renamed[(string) $user->name] = $newName;
        }
    }

    private function renamePendingApplicants(array &$renamed): void
    {
        $pending = DB::table('users')
            ->where(function ($query): void {
                $query->where('name', 'like', 'Calon Karyawan Demo%')
                    ->orWhere('name', 'like', 'Pendaftar Demo%')
                    ->orWhere('email', 'like', 'pendaftar.demo%@gmail.com');
            })
            ->orderBy('id')
            ->get();

        $nameOffset = 0;

        foreach ($pending->values() as $index => $user) {
            $newName = self::PREFERRED_PENDING_NAMES[$index] ?? null;
            if ($newName !== null && $this->nameExists($newName, (int) $user->id)) {
                $newName = null;
            }

            $newName ??= $this->nextAvailableName($nameOffset, (int) $user->id);
            DB::table('users')->where('id', $user->id)->update([
                'name' => $newName,
                'updated_at' => now(),
            ]);

            $renamed[(string) $user->name] = $newName;
        }
    }

    private function renameGenericLocationNames(): void
    {
        if (! Schema::hasTable('work_locations')) {
            return;
        }

        foreach (self::LOCATION_NAMES as $code => $name) {
            $location = DB::table('work_locations')->where('code', $code)->first();
            if (! $location) {
                continue;
            }

            if (preg_match('/^(?:lokasi|lokasi operasional|lokasi penempatan)\s*0*\d+$/iu', trim((string) $location->name))) {
                DB::table('work_locations')->where('id', $location->id)->update([
                    'name' => $name,
                    'updated_at' => now(),
                ]);
            }
        }
    }

    private function isStaffPlaceholder(string $name): bool
    {
        $name = trim($name);

        return (bool) preg_match('/^(?:leader|supervisor)\b.*\b\d+(?:\s+baru)*$/iu', $name);
    }

    private function staffRole(string $name, string $position, ?string $accountRole): ?string
    {
        $value = Str::lower($name.' '.$position.' '.($accountRole ?? ''));

        if (str_contains($value, 'supervisor') || str_contains($value, 'spv')) {
            return 'supervisor';
        }

        if (str_contains($value, 'leader')) {
            return 'leader';
        }

        return null;
    }

    private function nextAvailableName(int &$offset, ?int $ignoreUserId = null): string
    {
        $familyCount = count(self::FAMILY_NAMES);
        $totalCandidates = count(self::GIVEN_NAMES) * $familyCount;

        while ($offset < $totalCandidates) {
            $candidateIndex = $offset++;
            $given = self::GIVEN_NAMES[intdiv($candidateIndex, $familyCount)];
            $family = self::FAMILY_NAMES[$candidateIndex % $familyCount];
            $candidate = $given.' '.$family;

            if (! $this->nameExists($candidate, $ignoreUserId)) {
                return $candidate;
            }
        }

        throw new RuntimeException(
            'Tidak ada kombinasi nama simulasi yang tersedia. Periksa apakah data placeholder terlalu banyak atau daftar nama perlu diperluas.'
        );
    }

    private function nameExists(string $name, ?int $ignoreUserId = null): bool
    {
        $userExists = DB::table('users')
            ->where('name', $name)
            ->when($ignoreUserId !== null, fn ($query) => $query->where('id', '!=', $ignoreUserId))
            ->exists();

        return $userExists || DB::table('employees')->where('name', $name)->exists();
    }

    /** Keep private initial credentials usable by updating only the display-name column. */
    private function updateCredentialsFile(array $renamed): void
    {
        if ($renamed === []) {
            return;
        }

        $path = storage_path('app/private/akun-tambahan-lokasi.csv');
        if (! is_file($path) || ! is_readable($path) || ! is_writable(dirname($path))) {
            return;
        }

        $input = fopen($path, 'rb');
        if ($input === false) {
            return;
        }

        $rows = [];
        while (($row = fgetcsv($input, 0, ';')) !== false) {
            if (isset($row[0])) {
                $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $row[0]);
                if (isset($renamed[$row[0]])) {
                    $row[0] = $renamed[$row[0]];
                }
            }
            $rows[] = $row;
        }
        fclose($input);

        $temporaryPath = $path.'.tmp';
        $output = fopen($temporaryPath, 'wb');
        if ($output === false) {
            return;
        }

        fwrite($output, "\xEF\xBB\xBF");
        foreach ($rows as $row) {
            fputcsv($output, $row, ';');
        }
        fclose($output);
        @chmod($temporaryPath, 0600);
        rename($temporaryPath, $path);
        @chmod($path, 0600);
    }
};
