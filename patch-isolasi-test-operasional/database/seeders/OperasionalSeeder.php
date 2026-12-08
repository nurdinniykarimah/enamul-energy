<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Employee;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Data contoh untuk development. Semua nama, klien, dan kontak adalah rekaan.
 * Sengaja tidak mengisi nominal gaji, tarif, atau potongan apa pun.
 */
class OperasionalSeeder extends Seeder
{
    private int $sequence = 0;

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->error('Seeder ini hanya untuk environment local.');

            return;
        }

        if (DB::table('clients')->exists()) {
            if (app()->environment('testing')) {
                throw new \RuntimeException(
                    'OperasionalSeeder membutuhkan database test yang kosong. Tabel clients sudah berisi data; pastikan phpunit.xml memaksa DB_CONNECTION=sqlite dan DB_DATABASE=:memory:.'
                );
            }

            $this->command?->warn('Tabel klien sudah berisi data. Seeder dibatalkan agar tidak dobel.');

            return;
        }

        mt_srand(2026);
        DB::transaction(fn () => $this->fill());
        mt_srand();

        $this->command?->info('Data contoh berhasil diisi.');
    }

    private function fill(): void
    {
        $this->employee('M. Syaiful Saleh', 'Direktur', Role::Direktur);

        $komisaris = User::firstOrNew(['email' => 'komisaris@enamulenergyutama.com']);
        if (! $komisaris->exists) {
            $komisaris->forceFill(['name' => 'Fadhillah', 'password' => Str::random(32), 'role' => Role::Komisaris, 'is_active' => true])->save();
        }
        $this->employee('Sintia', 'Staf Administrasi', Role::Admin);
        $this->employee('Syahfurah Syaiful', 'Staf Keuangan', Role::Keuangan);

        $supervisors = [
            $this->employee('Agus Setiawan', 'Supervisor Lapangan', Role::Supervisor),
            $this->employee('Dewi Anggraini', 'Supervisor Lapangan', Role::Supervisor),
            $this->employee('Bambang Setiawan', 'Supervisor Lapangan', Role::Supervisor),
            $this->employee('Rina Puspita', 'Supervisor Lapangan', Role::Supervisor),
        ];

        $leaders = [
            $this->employee('Rudi Hartono', 'Leader Lapangan', Role::Leader),
            $this->employee('Siti Nurhaliza Putri', 'Leader Lapangan', Role::Leader),
            $this->employee('Hendra Gunawan', 'Leader Lapangan', Role::Leader),
            $this->employee('Maya Lestari', 'Leader Lapangan', Role::Leader),
            $this->employee('Dian Pratama', 'Leader Lapangan', Role::Leader),
            $this->employee('Fajar Ramadhan', 'Leader Lapangan', Role::Leader),
            $this->employee('Nadia Safitri', 'Leader Lapangan', Role::Leader),
            $this->employee('Rizky Maulana', 'Leader Lapangan', Role::Leader),
            $this->employee('Putri Anggraini', 'Leader Lapangan', Role::Leader),
            $this->employee('Yusuf Hidayat', 'Leader Lapangan', Role::Leader),
        ];

        $cleaners = [];
        foreach ([
            'Andi Pratama', 'Budi Santoso', 'Citra Ayu Wulandari', 'Dimas Saputra', 'Eka Rahmawati',
            'Fajar Nugroho', 'Gita Puspitasari', 'Hadi Firmansyah', 'Indah Safitri', 'Joko Susanto',
            'Kartika Sari', 'Lukman Hakim', 'Mega Utami', 'Nanda Kurniawan', 'Oktavia Ningsih',
            'Putra Ramadhan', 'Rina Marlina', 'Surya Adi Wijaya', 'Tia Anjani', 'Umar Fauzi',
        ] as $name) {
            $cleaners[] = $this->employee($name, 'Cleaning Service', Role::Karyawan);
        }

        $locations = $this->clientsAndLocations();
        $teams = [];

        foreach ($locations as $i => $location) {
            // Pola cakupan: Supervisor 1 menangani lokasi 1-3,
            // Supervisor 2 lokasi 4-6, Supervisor 3 lokasi 7-9,
            // dan Supervisor 4 lokasi 10.
            $supervisor = $supervisors[intdiv($i, 3)];
            $team = array_merge([$leaders[$i]], array_slice($cleaners, $i * 2, 2));
            $teams[$i] = $team;

            foreach ($team as $member) {
                $this->insert('assignments', [
                    'employee_id' => $member->id,
                    'work_location_id' => $location,
                    'leader_id' => $leaders[$i]->id,
                    'supervisor_id' => $supervisor->id,
                    'start_date' => $member->join_date->toDateString(),
                    'status' => 'aktif',
                ]);
            }

            // Supervisor tidak diberi jadwal karena kewajiban absennya belum dikonfirmasi.
        }

        $this->schedulesAndAttendances($locations, $teams);
        $this->overtimeAndBackup($locations, $teams);
    }

    private function employee(string $name, string $position, ?Role $role = null): Employee
    {
        $this->sequence++;
        $user = null;

        if ($role) {
            $domain = in_array($role, [Role::Komisaris, Role::Direktur, Role::Admin, Role::Keuangan], true)
                ? 'enamulenergyutama.com'
                : 'gmail.com';
            $email = Str::slug($name, '.').'@'.$domain;
            $user = User::firstOrNew(['email' => $email]);

            if (! $user->exists) {
                $user->forceFill(['name' => $name, 'password' => Str::random(32), 'role' => $role, 'is_active' => true]);
            } else {
                $user->name = $name;
                $user->role = $role;
            }

            $user->save();
        }

        $data = [
            'name' => $name,
            'position' => $position,
            'phone' => sprintf('0800-1000-%03d', $this->sequence),
            'address' => 'Jl. Melati No. '.$this->sequence.', Jakarta',
            'join_date' => Carbon::create(2022, 1, 10)->addDays($this->sequence * 23)->toDateString(),
        ];

        $existing = $user ? Employee::where('user_id', $user->id)->first() : null;

        if ($existing) {
            // Hanya data uji berkode DUMMY yang diganti. Data lain dibiarkan.
            if (Str::startsWith(Str::upper($existing->employee_code), 'DUMMY')) {
                $existing->fill($data)->forceFill(['is_active' => true])->save();
                $user->update(['name' => $name]);
            }

            return $existing;
        }

        $employee = Employee::firstOrCreate(['name' => $name], $data);

        if ($user && ! $employee->user_id) {
            $employee->update(['user_id' => $user->id]);
        }

        return $employee;
    }

    private function clientsAndLocations(): array
    {
        $locations = [];

        $clientSites = [
            ['KL-001', 'PT Cakrawala Media Nusantara', 'Media', 'Anton Wijaya', [
                'Gedung Redaksi Cakrawala', 'Studio Produksi Cakrawala', 'Gudang Distribusi Cakrawala',
            ]],
            ['KL-002', 'RS Harapan Sentosa', 'Rumah Sakit', 'dr. Melinda Sari', [
                'Gedung Rawat Inap Harapan Sentosa', 'Gedung Rawat Jalan Harapan Sentosa', 'Gedung Administrasi Harapan Sentosa',
            ]],
            ['KL-003', 'Universitas Bina Cendekia', 'Kampus', 'Prasetyo Utomo', [
                'Kampus Utama Bina Cendekia', 'Perpustakaan Bina Cendekia',
            ]],
            ['KL-004', 'PT Graha Mitra Persada', 'Perkantoran', 'Lina Hartati', [
                'Menara Graha Mitra', 'Gedung Annex Graha Mitra',
            ]],
        ];

        $locationSequence = 0;
        foreach ($clientSites as $clientIndex => [$code, $name, $type, $contact, $sites]) {
            $client = $this->insert('clients', [
                'code' => $code,
                'name' => $name,
                'type' => $type,
                'address' => 'Jl. Kenanga Raya No. '.($clientIndex + 10).', Jakarta',
                'contact_name' => $contact,
                'contact_phone' => sprintf('0800-2000-%03d', $clientIndex + 1),
            ]);

            foreach ($sites as $site) {
                $locationSequence++;
                $locations[] = $this->insert('work_locations', [
                    'client_id' => $client,
                    'code' => sprintf('LK-%03d', $locationSequence),
                    'name' => $site,
                    'address' => 'Jl. Kenanga Raya No. '.($clientIndex + 10).', Jakarta',
                    'contact_name' => $contact,
                ]);
            }
        }

        return $locations;
    }

    private function schedulesAndAttendances(array $locations, array $teams): void
    {
        $now = now();

        for ($offset = -13; $offset <= 7; $offset++) {
            $date = today()->addDays($offset)->toDateString();

            foreach ($teams as $i => $team) {
                foreach ($team as $n => $member) {
                    [$shift, $start, $end] = $n < 2 ? ['Pagi', '06:00:00', '14:00:00'] : ['Siang', '14:00:00', '22:00:00'];

                    $schedule = $this->insert('schedules', [
                        'employee_id' => $member->id,
                        'work_location_id' => $locations[$i],
                        'work_date' => $date,
                        'shift_name' => $shift,
                        'start_time' => $start,
                        'end_time' => $end,
                    ]);

                    $startAt = Carbon::parse("$date $start");

                    if ($startAt->greaterThan($now)) {
                        continue;
                    }

                    // Akun karyawan contoh dibiarkan belum absen hari ini untuk menguji check-in nanti.
                    if ($offset === 0 && ($i + $n) % 5 === 1) {
                        continue;
                    }

                    $chance = mt_rand(1, 100);

                    if ($offset < 0 && $chance > 93) {
                        $this->absence($schedule, $member, $team, $locations[$i], $date, $chance);

                        continue;
                    }

                    $late = mt_rand(1, 100) > 85 ? mt_rand(3, 35) : 0;
                    $checkIn = $startAt->copy()->addMinutes($late ?: -mt_rand(1, 15));
                    $endAt = Carbon::parse("$date $end");
                    $forgot = $offset < 0 && mt_rand(1, 100) > 96;
                    $checkOut = ($endAt->lessThan($now) && ! $forgot) ? $endAt->copy()->addMinutes(mt_rand(0, 12)) : null;

                    $attendance = $this->insert('attendances', [
                        'schedule_id' => $schedule,
                        'employee_id' => $member->id,
                        'check_in_at' => $checkIn->toDateTimeString(),
                        'check_out_at' => $checkOut?->toDateTimeString(),
                        'late_minutes' => $late,
                        'status' => 'hadir',
                        'verification_status' => ($offset < -2 && ! $forgot) ? 'terverifikasi' : 'menunggu',
                    ]);

                    if ($forgot) {
                        $this->insert('attendance_corrections', [
                            'attendance_id' => $attendance,
                            'requested_check_out' => $end,
                            'reason' => 'Lupa melakukan check-out setelah selesai bekerja.',
                            'status' => 'diajukan',
                        ]);
                    }
                }
            }
        }
    }

    private function absence(int $schedule, Employee $member, array $team, int $location, string $date, int $chance): void
    {
        $status = $chance > 98 ? 'absen' : ($chance > 95 ? 'sakit' : 'izin');

        $this->insert('attendances', [
            'schedule_id' => $schedule,
            'employee_id' => $member->id,
            'status' => $status,
            'verification_status' => 'terverifikasi',
        ]);

        if ($status === 'absen') {
            return;
        }

        $reason = $status === 'sakit' ? 'Demam dan perlu istirahat.' : 'Keperluan keluarga.';

        $leave = $this->insert('leave_requests', [
            'employee_id' => $member->id,
            'start_date' => $date,
            'end_date' => $date,
            'category' => $status,
            'reason' => $reason,
            'status' => 'disetujui',
        ]);

        $substitute = collect($team)->first(fn ($other) => ! $other->is($member));

        $this->insert('replacements', [
            'employee_id' => $member->id,
            'replacement_employee_id' => $substitute->id,
            'work_location_id' => $location,
            'leave_request_id' => $leave,
            'work_date' => $date,
            'reason' => $reason,
            'verification_status' => 'terverifikasi',
        ]);
    }

    private function overtimeAndBackup(array $locations, array $teams): void
    {
        foreach ($teams as $i => $team) {
            // Satu pengajuan izin mendatang per tim.
            $this->insert('leave_requests', [
                'employee_id' => $team[1]->id,
                'start_date' => today()->addDays(3 + $i)->toDateString(),
                'end_date' => today()->addDays(3 + $i)->toDateString(),
                'category' => 'izin',
                'reason' => 'Menghadiri acara keluarga.',
                'status' => 'diajukan',
            ]);

            foreach ([2, 5, 9] as $k => $daysAgo) {
                $member = $team[1 + ($k % (count($team) - 1))];
                $this->insert('overtimes', [
                    'employee_id' => $member->id,
                    'work_location_id' => $locations[$i],
                    'work_date' => today()->subDays($daysAgo)->toDateString(),
                    'start_time' => '14:00:00',
                    'end_time' => '16:00:00',
                    'reason' => 'Pembersihan tambahan setelah kegiatan di lokasi.',
                    'status' => $daysAgo > 2 ? 'disetujui' : 'diajukan',
                ]);
            }

            $this->insert('backup_assignments', [
                'employee_id' => $team[1]->id,
                'from_location_id' => $locations[$i],
                'to_location_id' => $locations[($i + 1) % count($locations)],
                'work_date' => today()->subDays(4 + $i)->toDateString(),
                'status' => $i < 3 ? 'terverifikasi' : 'diajukan',
            ]);
        }
    }

    private function insert(string $table, array $row): int
    {
        return DB::table($table)->insertGetId($row + ['created_at' => now(), 'updated_at' => now()]);
    }
}
