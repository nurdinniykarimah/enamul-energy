<?php

namespace Database\Seeders;

use App\Support\Payroll;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Dataset simulasi operasional 3 bulan untuk lingkungan lokal/demo.
 * Seluruh nominal gaji dan tarif yang dibuat diberi catatan DEMO.
 * Seeder ini tidak menghapus data dan hanya boleh dijalankan satu kali.
 */
class DemoOperasionalTigaBulanSeeder extends Seeder
{
    private const MARKER = 'demo_operasional_3_bulan_v1';

    private array $locations = [];
    private array $clients = [];
    private array $supervisors = [];
    private array $leaders = [];
    private array $workers = [];
    private array $teams = [];
    private array $employeeLocation = [];
    private array $userByEmployee = [];
    private array $actors = [];
    private array $auditRefs = [];
    private Carbon $from;
    private Carbon $today;
    private Carbon $scheduleUntil;

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->error('Dataset simulasi hanya boleh dibuat pada environment local/testing.');

            return;
        }

        foreach (['users', 'employees', 'clients', 'work_locations', 'assignments', 'schedules', 'attendances', 'attendance_corrections', 'leave_requests', 'replacements', 'overtimes', 'backup_assignments', 'settings', 'shift_templates', 'app_notifications', 'salary_profiles', 'transport_rates', 'payroll_periods', 'payroll_items', 'audit_logs'] as $table) {
            if (! Schema::hasTable($table)) {
                $this->command?->error("Tabel {$table} belum tersedia. Jalankan php artisan migrate terlebih dahulu.");

                return;
            }
        }

        if (DB::table('settings')->where('key', self::MARKER)->exists()) {
            $this->command?->warn('Dataset demo tiga bulan sudah pernah dibuat. Seeder dihentikan agar tidak menggandakan riwayat.');

            return;
        }

        $this->today = today();
        $this->from = $this->today->copy()->subMonthsNoOverflow(3);
        $this->scheduleUntil = $this->today->copy()->addDays(14);

        DB::transaction(function (): void {
            $this->loadActors();
            $this->prepareGeography();
            $this->loadStaffAndTeams();
            $this->prepareAssignments();
            $this->prepareSettingsAndShifts();
            $this->createSchedulesAndAttendance();
            $this->createLeaveAndReplacementHistory();
            $this->createCorrectionHistory();
            $this->createOvertimeHistory();
            $this->createTransportBackupHistory();
            $this->prepareSalaryAndTransportRates();
            $this->resolveHistoricalBacklog();
            $this->preparePayrollPeriods();
            $this->createPendingRegistrations();
            $this->createNotifications();
            $this->createAuditHistory();
            $this->validateDemoDataset();

            DB::table('settings')->updateOrInsert(
                ['key' => self::MARKER],
                ['value' => now()->toDateTimeString(), 'updated_by' => $this->actors['admin'] ?? null, 'updated_at' => now()],
            );
        });

        $this->command?->info('Dataset simulasi operasional 3 bulan berhasil dibuat.');
        $this->command?->line('Rentang aktivitas: '.$this->from->format('d/m/Y').' – '.$this->today->format('d/m/Y').'.');
        $this->command?->line('10 lokasi Sumatera Utara, jadwal, absensi, persetujuan, lembur, back-up, tarif, profil gaji, payroll, notifikasi, dan riwayat aktivitas telah disiapkan.');
        $this->command?->warn('Nominal gaji/tarif berlabel SIMULASI DEMO. Bukti foto kerja tidak dibuat-buat; unggah foto asli dari perangkat saat menguji fitur bukti pengerjaan.');
    }

    private function loadActors(): void
    {
        foreach (['admin', 'direktur', 'keuangan', 'komisaris', 'supervisor', 'leader', 'karyawan'] as $role) {
            $this->actors[$role] = DB::table('users')->where('role', $role)->orderBy('id')->value('id');
        }

        foreach (['admin', 'direktur', 'keuangan'] as $requiredRole) {
            if (! $this->actors[$requiredRole]) {
                throw new \RuntimeException("Akun peran {$requiredRole} belum tersedia. Jalankan migration sinkronisasi akun terlebih dahulu.");
            }
        }
    }

    private function prepareGeography(): void
    {
        // Alamat dibuat pada tingkat kecamatan/kota untuk dataset demo.
        // Nama klien, PIC, nomor kontak, dan nama lokasi yang sudah ada tetap dipertahankan.
        $clientAddresses = [
            'KL-001' => 'Medan Kota, Kota Medan, Sumatera Utara (alamat simulasi)',
            'KL-002' => 'Medan Johor, Kota Medan, Sumatera Utara (alamat simulasi)',
            'KL-003' => 'Pematangsiantar, Sumatera Utara (alamat simulasi)',
            'KL-004' => 'Medan Petisah, Kota Medan, Sumatera Utara (alamat simulasi)',
        ];

        foreach ($clientAddresses as $code => $address) {
            DB::table('clients')->where('code', $code)->update([
                'address' => $address,
                'updated_at' => now(),
            ]);
        }

        $this->clients = DB::table('clients')->orderBy('code')->get()->keyBy('code')->all();

        // Titik koordinat adalah perkiraan kawasan kota/kecamatan, bukan titik gedung riil.
        $siteRows = [
            ['LK-001', 'Medan Kota, Kota Medan, Sumatera Utara (titik simulasi)', 3.5897, 98.6738],
            ['LK-002', 'Medan Petisah, Kota Medan, Sumatera Utara (titik simulasi)', 3.5868, 98.6625],
            ['LK-003', 'Medan Belawan, Kota Medan, Sumatera Utara (titik simulasi)', 3.7750, 98.6833],
            ['LK-004', 'Medan Johor, Kota Medan, Sumatera Utara (titik simulasi)', 3.5291, 98.6558],
            ['LK-005', 'Kota Tebing Tinggi, Sumatera Utara (titik simulasi)', 3.3274, 99.1513],
            ['LK-006', 'Lubuk Pakam, Kabupaten Deli Serdang, Sumatera Utara (titik simulasi)', 3.5560, 98.8780],
            ['LK-007', 'Kota Pematangsiantar, Sumatera Utara (titik simulasi)', 2.9595, 99.0687],
            ['LK-008', 'Kota Binjai, Sumatera Utara (titik simulasi)', 3.6000, 98.4850],
            ['LK-009', 'Stabat, Kabupaten Langkat, Sumatera Utara (titik simulasi)', 3.7597, 98.4512],
            ['LK-010', 'Kabanjahe, Kabupaten Karo, Sumatera Utara (titik simulasi)', 3.1001, 98.4909],
        ];

        foreach ($siteRows as [$code, $address, $lat, $lng]) {
            DB::table('work_locations')->where('code', $code)->update([
                'address' => $address,
                'latitude' => $lat,
                'longitude' => $lng,
                'is_active' => true,
                'updated_at' => now(),
            ]);
        }

        $this->locations = DB::table('work_locations')->whereIn('code', array_column($siteRows, 0))->orderBy('code')->get()->all();
        if (count($this->locations) !== 10) {
            throw new \RuntimeException('Seeder membutuhkan tepat sepuluh lokasi LK-001 sampai LK-010. Jalankan migration lokasi terlebih dahulu.');
        }

        // Baris tambahan di luar sepuluh lokasi utama tetap menggunakan kawasan Sumatera Utara.
        $extraClientAddresses = [
            'Lubuk Pakam, Kabupaten Deli Serdang, Sumatera Utara (alamat simulasi)',
            'Binjai, Sumatera Utara (alamat simulasi)',
            'Pematangsiantar, Sumatera Utara (alamat simulasi)',
            'Stabat, Kabupaten Langkat, Sumatera Utara (alamat simulasi)',
            'Kabanjahe, Kabupaten Karo, Sumatera Utara (alamat simulasi)',
        ];
        $knownClientCodes = array_keys($clientAddresses);
        foreach (DB::table('clients')->whereNotIn('code', $knownClientCodes)->orderBy('id')->get() as $index => $client) {
            DB::table('clients')->where('id', $client->id)->update([
                'address' => $extraClientAddresses[$index % count($extraClientAddresses)],
                'updated_at' => now(),
            ]);
        }

        $knownLocationCodes = array_column($siteRows, 0);
        foreach (DB::table('work_locations')->whereNotIn('code', $knownLocationCodes)->orderBy('id')->get() as $index => $location) {
            $site = $siteRows[$index % count($siteRows)];
            DB::table('work_locations')->where('id', $location->id)->update([
                'address' => $site[1],
                'latitude' => $site[2],
                'longitude' => $site[3],
                'radius_m' => $location->radius_m ?: 200,
                'updated_at' => now(),
            ]);
        }

        $employeeAreas = [
            'Medan Kota, Kota Medan, Sumatera Utara',
            'Medan Johor, Kota Medan, Sumatera Utara',
            'Medan Baru, Kota Medan, Sumatera Utara',
            'Medan Petisah, Kota Medan, Sumatera Utara',
            'Medan Selayang, Kota Medan, Sumatera Utara',
            'Medan Tuntungan, Kota Medan, Sumatera Utara',
            'Medan Denai, Kota Medan, Sumatera Utara',
            'Medan Timur, Kota Medan, Sumatera Utara',
            'Medan Barat, Kota Medan, Sumatera Utara',
            'Medan Helvetia, Kota Medan, Sumatera Utara',
            'Medan Amplas, Kota Medan, Sumatera Utara',
            'Medan Deli, Kota Medan, Sumatera Utara',
            'Medan Labuhan, Kota Medan, Sumatera Utara',
            'Percut Sei Tuan, Kabupaten Deli Serdang, Sumatera Utara',
            'Tanjung Morawa, Kabupaten Deli Serdang, Sumatera Utara',
            'Lubuk Pakam, Kabupaten Deli Serdang, Sumatera Utara',
            'Binjai, Sumatera Utara',
            'Stabat, Kabupaten Langkat, Sumatera Utara',
            'Pematangsiantar, Sumatera Utara',
            'Tebing Tinggi, Sumatera Utara',
            'Kabanjahe, Kabupaten Karo, Sumatera Utara',
            'Berastagi, Kabupaten Karo, Sumatera Utara',
            'Kisaran, Kabupaten Asahan, Sumatera Utara',
            'Tanjungbalai, Sumatera Utara',
        ];

        foreach (DB::table('employees')->orderBy('id')->get(['id']) as $index => $employee) {
            DB::table('employees')->where('id', $employee->id)->update([
                'address' => $employeeAreas[$index % count($employeeAreas)].' (alamat simulasi)',
                'updated_at' => now(),
            ]);
        }
    }

    private function loadStaffAndTeams(): void
    {
        $employees = DB::table('employees as e')
            ->leftJoin('users as u', 'u.id', '=', 'e.user_id')
            ->where('e.is_active', true)
            ->orderBy('e.id')
            ->get(['e.*', 'u.role as account_role', 'u.id as linked_user_id']);

        $isSupervisor = fn ($e) => str_contains(Str::lower($e->position), 'supervisor') || str_contains(Str::lower($e->position), 'spv') || $e->account_role === 'supervisor';
        $isLeader = fn ($e) => str_contains(Str::lower($e->position), 'leader') || $e->account_role === 'leader';
        $isCore = fn ($e) => in_array($e->account_role, ['direktur', 'admin', 'keuangan', 'komisaris'], true)
            || str_contains(Str::lower($e->position), 'direktur')
            || str_contains(Str::lower($e->position), 'administrasi')
            || str_contains(Str::lower($e->position), 'keuangan');

        $this->supervisors = $employees->filter($isSupervisor)->values()->all();
        $this->leaders = $employees->filter($isLeader)->values()->all();
        $this->workers = $employees->reject(fn ($e) => $isSupervisor($e) || $isLeader($e) || $isCore($e))->values()->all();

        if (count($this->supervisors) < 4 || count($this->leaders) < 10 || count($this->workers) < 20) {
            throw new \RuntimeException('Data staf belum siap. Pastikan migration sinkronisasi akun dan 10 lokasi sudah dijalankan. Dibutuhkan 4 Supervisor, 10 Leader, dan sedikitnya 20 karyawan lapangan.');
        }

        $fieldStaff = collect(array_merge($this->supervisors, $this->leaders, $this->workers))->keyBy('id');
        foreach ($fieldStaff as $index => $employee) {
            $joined = Carbon::parse($employee->join_date);
            $createdByTenLocationMigration = preg_match('/^EE-\d{4}-\d{4}$/', (string) $employee->employee_code) === 1;
            if ($joined->gt($this->from) && $createdByTenLocationMigration) {
                // Hanya Leader/Supervisor tambahan yang dibuat migration ini diberi tanggal mulai
                // demo bertahap pada bulan pertama. Tanggal bergabung staf existing tidak diubah.
                $joined = $this->from->copy()->addDays(((int) $employee->id + (int) $index) % 18);
                DB::table('employees')->where('id', $employee->id)->update([
                    'join_date' => $joined->toDateString(),
                    'employment_status' => 'active',
                    'status_effective_date' => null,
                    'updated_at' => now(),
                ]);
                $employee->join_date = $joined->toDateString();
            } else {
                DB::table('employees')->where('id', $employee->id)->update([
                    'employment_status' => 'active',
                    'status_effective_date' => null,
                    'updated_at' => now(),
                ]);
            }
        }

        foreach ($employees as $employee) {
            if ($employee->linked_user_id) {
                $this->userByEmployee[$employee->id] = (int) $employee->linked_user_id;
            }
        }

        $this->supervisors = array_slice($this->supervisors, 0, 4);
        $this->leaders = array_slice($this->leaders, 0, 10);
    }

    private function prepareAssignments(): void
    {
        $workersPerLocation = array_fill(0, 10, []);
        foreach ($this->workers as $index => $worker) {
            $workersPerLocation[$index % 10][] = $worker;
        }

        foreach ($this->locations as $index => $location) {
            $leader = $this->leaders[$index];
            $supervisor = $this->supervisors[intdiv($index, 3)];
            $team = array_merge([$leader], $workersPerLocation[$index]);
            $this->teams[$location->id] = $team;

            foreach ($team as $member) {
                $this->employeeLocation[$member->id] = (int) $location->id;
                $placementStart = Carbon::parse($member->join_date)->max($this->from)->toDateString();
                $previousEnd = Carbon::parse($placementStart)->subDay()->toDateString();

                // Tutup penempatan aktif lama tanpa membuat rentang tanggal negatif.
                $activeAssignments = DB::table('assignments')->where('employee_id', $member->id)->where('status', 'aktif')->get();
                foreach ($activeAssignments as $oldAssignment) {
                    $oldStart = Carbon::parse($oldAssignment->start_date);
                    if ($oldStart->gt(Carbon::parse($previousEnd))) {
                        $oldStart = Carbon::parse($previousEnd);
                    }
                    DB::table('assignments')->where('id', $oldAssignment->id)->update([
                        'start_date' => $oldStart->toDateString(),
                        'end_date' => $previousEnd,
                        'status' => 'selesai',
                        'updated_at' => Carbon::parse($previousEnd)->setTime(17, 0),
                    ]);
                }

                DB::table('assignments')->insert([
                    'employee_id' => $member->id,
                    'work_location_id' => $location->id,
                    'leader_id' => $leader->id,
                    'supervisor_id' => $supervisor->id,
                    'start_date' => $placementStart,
                    'end_date' => null,
                    'status' => 'aktif',
                    'created_at' => Carbon::parse($placementStart)->subDays(7)->setTime(9, 0),
                    'updated_at' => Carbon::parse($placementStart)->setTime(9, 0),
                ]);
            }
        }
    }

    private function prepareSettingsAndShifts(): void
    {
        $settings = [
            'company_name' => 'PT Enamul Energy Utama',
            'default_radius_m' => '200',
            'max_gps_accuracy_m' => '100',
            'late_tolerance_minutes' => '5',
            'checkin_open_minutes' => '120',
            'checkout_close_minutes' => '240',
            'photo_enabled' => '1',
            'photo_interval_minutes' => '60',
        ];

        foreach ($settings as $key => $value) {
            DB::table('settings')->insertOrIgnore(['key' => $key, 'value' => $value, 'updated_by' => $this->actors['admin'] ?? null, 'updated_at' => now()]);
        }

        foreach ([
            'demo_dataset_active' => '1',
            'demo_dataset_period' => $this->from->toDateString().' sampai '.$this->today->toDateString(),
            'demo_dataset_notice' => 'DATA SIMULASI: alamat wilayah, titik GPS, nominal gaji, tarif, dan riwayat operasional wajib diverifikasi sebelum produksi.',
        ] as $key => $value) {
            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                ['value' => $value, 'updated_by' => $this->actors['admin'] ?? null, 'updated_at' => now()],
            );
        }

        $shifts = [
            ['Pagi', '06:00:00', '14:00:00', 30],
            ['Reguler', '07:00:00', '16:00:00', 60],
            ['Siang', '14:00:00', '22:00:00', 30],
        ];

        foreach ($shifts as [$name, $start, $end, $break]) {
            DB::table('shift_templates')->updateOrInsert(
                ['name' => $name],
                ['start_time' => $start, 'end_time' => $end, 'break_minutes' => $break, 'updated_at' => now(), 'created_at' => now()],
            );
        }
    }

    private function createSchedulesAndAttendance(): void
    {
        $workerIndex = [];
        foreach ($this->workers as $index => $worker) {
            $workerIndex[$worker->id] = $index;
        }

        $leaderIds = array_column($this->leaders, 'id');

        foreach ($this->teams as $locationId => $team) {
            $location = collect($this->locations)->firstWhere('id', $locationId);
            foreach ($team as $member) {
                $isLeader = in_array($member->id, $leaderIds, true);
                if ($isLeader) {
                    [$shift, $start, $end, $break] = ['Reguler', '07:00:00', '16:00:00', 60];
                } else {
                    $pattern = $workerIndex[$member->id] % 3;
                    [$shift, $start, $end, $break] = match ($pattern) {
                        0 => ['Pagi', '06:00:00', '14:00:00', 30],
                        1 => ['Siang', '14:00:00', '22:00:00', 30],
                        default => ['Reguler', '07:00:00', '16:00:00', 60],
                    };
                }

                $employeeStart = Carbon::parse($member->join_date)->max($this->from);
                for ($date = $employeeStart->copy(); $date->lte($this->scheduleUntil); $date->addDay()) {
                    if ($date->isSunday()) {
                        continue;
                    }

                    $dateString = $date->toDateString();
                    $reserveIndex = $this->replacementReserveIndex($dateString);
                    if ($reserveIndex !== null && (int) $this->workers[$reserveIndex]->id === (int) $member->id) {
                        // Karyawan cadangan tidak dijadwalkan di lokasi asal pada hari ini.
                        continue;
                    }

                    $historic = $date->lt($this->today);
                    $createdAt = $historic ? $date->copy()->subDays(7)->setTime(8, 0) : now();
                    $updatedAt = $historic ? $date->copy()->subDay()->setTime(17, 0) : now();
                    $schedule = DB::table('schedules')->where('employee_id', $member->id)->where('work_date', $dateString)->first();

                    if ($schedule) {
                        DB::table('schedules')->where('id', $schedule->id)->update([
                            'work_location_id' => $locationId,
                            'shift_name' => $shift,
                            'start_time' => $start,
                            'end_time' => $end,
                            'break_minutes' => $break,
                            'created_at' => $createdAt,
                            'updated_at' => $updatedAt,
                        ]);
                        $scheduleId = (int) $schedule->id;
                    } else {
                        $scheduleId = DB::table('schedules')->insertGetId([
                            'employee_id' => $member->id,
                            'work_location_id' => $locationId,
                            'work_date' => $dateString,
                            'shift_name' => $shift,
                            'start_time' => $start,
                            'end_time' => $end,
                            'break_minutes' => $break,
                            'created_at' => $createdAt,
                            'updated_at' => $updatedAt,
                        ]);
                    }

                    if ($date->gt($this->today)) {
                        continue;
                    }

                    if (DB::table('attendances')->where('schedule_id', $scheduleId)->exists()) {
                        continue;
                    }

                    $this->createAttendance($scheduleId, $member, $location, $date, $start, $end);
                }
            }
        }

        $this->backfillAttendanceCoordinates();
    }

    /** Isi koordinat demo pada absensi historis yang berasal dari dump lama dan belum memiliki GPS. */
    private function backfillAttendanceCoordinates(): void
    {
        $rows = DB::table('attendances as a')
            ->join('schedules as s', 's.id', '=', 'a.schedule_id')
            ->join('work_locations as l', 'l.id', '=', 's.work_location_id')
            ->whereBetween('s.work_date', [$this->from->toDateString(), $this->today->toDateString()])
            ->where('a.status', 'hadir')
            ->get(['a.id', 'a.employee_id', 's.work_date', 'a.check_in_at', 'a.check_out_at', 'a.verification_status', 'a.reviewed_by', 'a.reviewed_at', 'a.in_lat', 'a.in_lng', 'a.in_accuracy', 'a.in_distance', 'a.in_geo', 'a.out_lat', 'a.out_lng', 'a.out_accuracy', 'a.out_distance', 'a.out_geo', 'l.latitude', 'l.longitude']);

        foreach ($rows as $row) {
            $seed = abs(crc32((string) $row->id));
            $latOffset = (($seed % 17) - 8) * 0.00004;
            $lngOffset = ((intdiv($seed, 17) % 17) - 8) * 0.00004;
            $outside = $row->verification_status === 'pengecualian';
            $changes = [];

            if ($row->in_lat === null && $row->check_in_at) {
                $changes += [
                    'in_lat' => (float) $row->latitude + $latOffset,
                    'in_lng' => (float) $row->longitude + $lngOffset,
                    'in_accuracy' => 25,
                    'in_distance' => $outside ? 260 : 35,
                    'in_geo' => $outside ? 'outside' : 'inside',
                ];
            }
            if ($row->out_lat === null && $row->check_out_at) {
                $changes += [
                    'out_lat' => (float) $row->latitude + ($latOffset * 0.7),
                    'out_lng' => (float) $row->longitude + ($lngOffset * 0.7),
                    'out_accuracy' => 30,
                    'out_distance' => 40,
                    'out_geo' => 'inside',
                ];
            }

            // Riwayat yang sudah terverifikasi harus menampilkan siapa yang memeriksa dan kapan.
            if ($row->verification_status === 'terverifikasi' && ! $row->reviewed_by) {
                $changes += [
                    'reviewed_by' => $this->supervisorUserFor((int) $row->employee_id),
                    'reviewed_at' => Carbon::parse($row->work_date)->addDay()->setTime(9, 0),
                    'review_note' => 'Verifikasi histori kehadiran (data simulasi).',
                ];
            }

            if ($changes) {
                DB::table('attendances')->where('id', $row->id)->update($changes + ['updated_at' => now()]);
            }
        }
    }

    private function createAttendance(int $scheduleId, object $employee, object $location, Carbon $date, string $start, string $end): void
    {
        $dateString = $date->toDateString();
        $seed = abs(crc32($employee->id.'|'.$dateString));
        $bucket = $seed % 100;
        $isToday = $date->isSameDay($this->today);
        $startAt = Carbon::parse($dateString.' '.$start);
        $endAt = Carbon::parse($dateString.' '.$end);

        if ($isToday && now()->lt($startAt)) {
            return;
        }

        if ($isToday && $bucket % 4 === 0) {
            // Sebagian jadwal hari ini memang belum check-in.
            return;
        }

        if (! $isToday && $bucket < 2) {
            DB::table('attendances')->insert([
                'schedule_id' => $scheduleId,
                'employee_id' => $employee->id,
                'status' => 'absen',
                'verification_status' => 'terverifikasi',
                'reviewed_by' => $this->supervisorUserFor($employee->id),
                'reviewed_at' => $date->copy()->addDays(1)->setTime(9, 0),
                'created_at' => $date->copy()->setTime(22, 0),
                'updated_at' => $date->copy()->addDays(1)->setTime(9, 0),
            ]);

            return;
        }

        $late = $bucket >= 8 && $bucket <= 17 ? 5 + ($seed % 22) : 0;
        $checkIn = $startAt->copy()->addMinutes($late ?: -($seed % 9));
        $checkOut = $endAt->copy()->addMinutes($seed % 11);
        $early = 0;
        if (! $isToday && $bucket >= 94 && $bucket <= 96) {
            $early = 10 + ($seed % 21);
            $checkOut = $endAt->copy()->subMinutes($early);
        }

        $verification = $isToday ? 'menunggu' : 'terverifikasi';
        $exceptionReason = null;
        if (! $isToday && $date->gte($this->today->copy()->subDays(6)) && $bucket % 13 === 0) {
            $verification = 'menunggu';
        } elseif (! $isToday && $date->gte($this->today->copy()->subDays(6)) && $bucket % 29 === 0) {
            $verification = 'pengecualian';
            $exceptionReason = 'GPS demo di luar radius; menunggu pemeriksaan Supervisor.';
        }

        $distance = $verification === 'pengecualian' ? 260 : 18 + ($seed % 65);
        $latOffset = (($seed % 17) - 8) * 0.00004;
        $lngOffset = ((intdiv($seed, 17) % 17) - 8) * 0.00004;
        $outLat = $latOffset * 0.7;
        $outLng = $lngOffset * 0.7;

        $checkOutValue = $isToday ? null : $checkOut->toDateTimeString();
        DB::table('attendances')->insert([
            'schedule_id' => $scheduleId,
            'employee_id' => $employee->id,
            'check_in_at' => $checkIn->toDateTimeString(),
            'check_out_at' => $checkOutValue,
            'late_minutes' => $late,
            'status' => 'hadir',
            'verification_status' => $verification,
            'in_lat' => (float) $location->latitude + $latOffset,
            'in_lng' => (float) $location->longitude + $lngOffset,
            'in_accuracy' => 20 + ($seed % 35),
            'in_distance' => $distance,
            'in_geo' => $verification === 'pengecualian' ? 'outside' : 'inside',
            'out_lat' => $isToday ? null : (float) $location->latitude + $outLat,
            'out_lng' => $isToday ? null : (float) $location->longitude + $outLng,
            'out_accuracy' => $isToday ? null : 25 + ($seed % 30),
            'out_distance' => $isToday ? null : 20 + ($seed % 60),
            'out_geo' => $isToday ? null : 'inside',
            'early_leave_minutes' => $early,
            'early_leave_reason' => $early ? 'Keperluan mendesak, dicatat sebagai data simulasi.' : null,
            'exception_reason' => $exceptionReason,
            'reviewed_by' => $verification === 'terverifikasi' ? $this->supervisorUserFor($employee->id) : null,
            'reviewed_at' => $verification === 'terverifikasi' && ! $isToday ? $date->copy()->addDays(1)->setTime(9, 0) : null,
            'created_at' => $checkIn->copy()->addMinutes(1),
            'updated_at' => $isToday ? now() : $date->copy()->addDays(1)->setTime(9, 0),
        ]);
    }

    private function createLeaveAndReplacementHistory(): void
    {
        $specs = [
            ['2026-09-15', 0, 'sakit', 'disetujui', true],
            ['2026-09-24', 2, 'izin_pribadi', 'disetujui', true],
            ['2026-09-28', 4, 'izin_pribadi', 'ditolak', false],
            ['2026-10-08', 6, 'sakit', 'disetujui', true],
            ['2026-10-19', 8, 'izin_pribadi', 'disetujui', false],
            ['2026-10-27', 10, 'izin_pribadi', 'ditolak', false],
            ['2026-11-05', 12, 'sakit', 'disetujui', true],
            ['2026-11-17', 14, 'izin_pribadi', 'disetujui', true],
            ['2026-11-25', 16, 'keluarga', 'disetujui', false],
        ];

        foreach ($specs as [$dateString, $workerIndex, $category, $status, $withReplacement]) {
            $date = Carbon::parse($dateString);
            if ($date->lt($this->from) || $date->gt($this->today) || $date->isSunday()) {
                continue;
            }

            $employee = $this->workers[$workerIndex % count($this->workers)];
            $locationId = $this->employeeLocation[$employee->id];
            $schedule = DB::table('schedules')->where('employee_id', $employee->id)->where('work_date', $dateString)->first();
            if (! $schedule) {
                continue;
            }

            $leaveId = $this->insertOnce('leave_requests', [
                'employee_id' => $employee->id,
                'start_date' => $dateString,
                'end_date' => $dateString,
                'category' => $category,
                'reason' => $category === 'sakit' ? 'Tidak dapat bekerja karena kondisi kesehatan.' : 'Keperluan pribadi yang sudah dikomunikasikan kepada atasan.',
            ], [
                'status' => $status,
                'requested_by' => $this->userByEmployee[$employee->id] ?? null,
                'leader_note' => in_array($status, ['disetujui', 'ditolak'], true) ? 'Pengajuan telah diperiksa dan diteruskan oleh Leader (alur simulasi).' : null,
                'reviewed_by' => $status === 'disetujui' || $status === 'ditolak' ? $this->supervisorUserFor($employee->id) : null,
                'reviewed_at' => $status === 'disetujui' || $status === 'ditolak' ? $date->copy()->subDays(2)->setTime(15, 0) : null,
                'decision_note' => $status === 'disetujui' ? 'Disetujui sesuai alur persetujuan.' : ($status === 'ditolak' ? 'Jadwal operasional tidak memungkinkan.' : null),
                'created_at' => $date->copy()->subDays(4)->setTime(10, 0),
                'updated_at' => $date->copy()->subDays(2)->setTime(15, 0),
            ]);

            if ($status === 'disetujui') {
                DB::table('attendances')->where('schedule_id', $schedule->id)->update([
                    'status' => $category === 'sakit' ? 'sakit' : 'izin',
                    'check_in_at' => null,
                    'check_out_at' => null,
                    'late_minutes' => 0,
                    'early_leave_minutes' => 0,
                    'verification_status' => 'terverifikasi',
                    'reviewed_by' => $this->supervisorUserFor($employee->id),
                    'reviewed_at' => $date->copy()->addDay()->setTime(9, 0),
                    'updated_at' => $date->copy()->addDay()->setTime(9, 0),
                ]);

                if ($withReplacement) {
                    $reserveIndex = $this->replacementReserveIndex($dateString);
                    $substitute = $reserveIndex !== null ? $this->workers[$reserveIndex] : null;
                    if ($substitute) {
                        $this->prepareReplacementDuty($substitute, $schedule, $locationId, $date, $employee->id);
                        $this->insertOnce('replacements', [
                            'employee_id' => $employee->id,
                            'replacement_employee_id' => $substitute->id,
                            'work_location_id' => $locationId,
                            'leave_request_id' => $leaveId,
                            'work_date' => $dateString,
                            'reason' => 'Pengganti disiapkan untuk menjaga layanan lokasi tetap berjalan.',
                        ], [
                            'verification_status' => 'terverifikasi',
                            'requested_by' => $this->leaderUserFor($employee->id) ?? $this->actors['admin'] ?? null,
                            'reviewed_by' => $this->supervisorUserFor($employee->id),
                            'reviewed_at' => $date->copy()->addDay()->setTime(10, 0),
                            'decision_note' => 'Pengganti dikonfirmasi oleh Supervisor.',
                            'created_at' => $date->copy()->subDay()->setTime(13, 0),
                            'updated_at' => $date->copy()->addDay()->setTime(10, 0),
                        ]);
                    }
                }
            }
        }

        // Dua pengajuan izin untuk tanggal mendatang: satu menunggu Leader, satu menunggu Supervisor.
        foreach ([
            [0, 2, 'menunggu_leader', 'Keperluan keluarga pada jadwal mendatang.'],
            [5, 4, 'menunggu_supervisor', 'Pemeriksaan kesehatan yang sudah dijadwalkan.'],
        ] as [$workerIndex, $daysAhead, $status, $reason]) {
            $employee = $this->workers[$workerIndex % count($this->workers)];
            $date = $this->nextWorkday($this->today->copy()->addDays($daysAhead));
            $this->insertOnce('leave_requests', [
                'employee_id' => $employee->id,
                'start_date' => $date->toDateString(),
                'end_date' => $date->toDateString(),
                'category' => $status === 'menunggu_supervisor' ? 'sakit' : 'izin_pribadi',
                'reason' => $reason,
            ], [
                'status' => $status,
                'requested_by' => $status === 'menunggu_supervisor'
                    ? ($this->leaderUserFor($employee->id) ?? $this->userByEmployee[$employee->id] ?? null)
                    : ($this->userByEmployee[$employee->id] ?? null),
                'leader_note' => $status === 'menunggu_supervisor' ? 'Leader merekomendasikan pengajuan ini untuk diproses Supervisor.' : null,
                'created_at' => now()->subHours(5),
                'updated_at' => now()->subHours(2),
            ]);
        }

        // Usulan pengganti terbaru yang masih menunggu verifikasi.
        $employee = $this->workers[9 % count($this->workers)];
        $locationId = $this->employeeLocation[$employee->id];
        $substitute = $this->workers[(9 + 7) % count($this->workers)];
        if ($substitute && (int) $substitute->id !== (int) $employee->id) {
            $date = $this->today->copy()->addDay();
            while (! $date->isSunday()) {
                $date->addDay();
            }
            $this->insertOnce('replacements', [
                'employee_id' => $employee->id,
                'replacement_employee_id' => $substitute->id,
                'work_location_id' => $locationId,
                'leave_request_id' => null,
                'work_date' => $date->toDateString(),
                'reason' => 'Permintaan pengganti untuk jadwal tambahan yang akan datang.',
            ], [
                'verification_status' => 'menunggu',
                'requested_by' => $this->leaderUserFor($employee->id) ?? $this->actors['leader'] ?? $this->actors['admin'] ?? null,
                'created_at' => now()->subHours(3),
                'updated_at' => now()->subHours(3),
            ]);
        }
    }

    /** Hari historis yang disediakan untuk petugas cadangan (tanpa jadwal di lokasi asal). */
    private function replacementReserveIndex(string $dateString): ?int
    {
        $absentWorkerByDate = [
            '2026-09-15' => 0,
            '2026-09-24' => 2,
            '2026-10-08' => 6,
            '2026-11-05' => 12,
            '2026-11-17' => 14,
        ];
        if (! isset($absentWorkerByDate[$dateString])) {
            return null;
        }

        return ($absentWorkerByDate[$dateString] + 7) % count($this->workers);
    }

    /** Buat shift pengganti dan absensi terverifikasi setelah permintaan disetujui. */
    private function prepareReplacementDuty(object $substitute, object $sourceSchedule, int $locationId, Carbon $date, int $absentEmployeeId): void
    {
        $scheduleId = DB::table('schedules')->insertGetId([
            'employee_id' => $substitute->id,
            'work_location_id' => $locationId,
            'work_date' => $date->toDateString(),
            'shift_name' => $sourceSchedule->shift_name,
            'start_time' => $sourceSchedule->start_time,
            'end_time' => $sourceSchedule->end_time,
            'break_minutes' => $sourceSchedule->break_minutes ?? 0,
            'created_at' => $date->copy()->subDays(2)->setTime(10, 0),
            'updated_at' => $date->copy()->setTime(9, 0),
        ]);

        $location = DB::table('work_locations')->find($locationId);
        $startAt = Carbon::parse($date->toDateString().' '.$sourceSchedule->start_time)->addMinutes(3);
        $endAt = Carbon::parse($date->toDateString().' '.$sourceSchedule->end_time)->subMinutes(2);
        $reviewer = $this->supervisorUserFor($absentEmployeeId);

        DB::table('attendances')->insert([
            'schedule_id' => $scheduleId,
            'employee_id' => $substitute->id,
            'check_in_at' => $startAt,
            'check_out_at' => $endAt,
            'late_minutes' => 0,
            'status' => 'hadir',
            'verification_status' => 'terverifikasi',
            'in_lat' => $location->latitude,
            'in_lng' => $location->longitude,
            'in_accuracy' => 20,
            'in_distance' => 10,
            'in_geo' => 'inside',
            'out_lat' => $location->latitude,
            'out_lng' => $location->longitude,
            'out_accuracy' => 25,
            'out_distance' => 12,
            'out_geo' => 'inside',
            'early_leave_minutes' => 0,
            'reviewed_by' => $reviewer,
            'reviewed_at' => $date->copy()->addDay()->setTime(9, 0),
            'review_note' => 'Kehadiran petugas pengganti terverifikasi (data simulasi).',
            'created_at' => $startAt->copy()->addMinute(),
            'updated_at' => $date->copy()->addDay()->setTime(9, 0),
        ]);
    }

    private function createCorrectionHistory(): void
    {
        $history = [
            ['2026-10-14', 1, 'disetujui', 'Check-out sudah dilakukan, tetapi perangkat kehilangan koneksi.'],
            ['2026-11-12', 3, 'disetujui', 'Jam check-in perlu disesuaikan dengan catatan serah terima shift.'],
            ['2026-11-19', 7, 'ditolak', 'Bukti pendukung tidak sesuai dengan tanggal pengajuan.'],
        ];

        foreach ($history as [$dateString, $workerIndex, $status, $reason]) {
            $date = Carbon::parse($dateString);
            if ($date->lt($this->from) || $date->gt($this->today)) {
                continue;
            }
            $employee = $this->workers[$workerIndex % count($this->workers)];
            $schedule = DB::table('schedules')->where('employee_id', $employee->id)->where('work_date', $dateString)->first();
            if (! $schedule) {
                continue;
            }
            $attendance = DB::table('attendances')->where('schedule_id', $schedule->id)->first();
            if (! $attendance) {
                continue;
            }
            if ($attendance->status !== 'hadir' || ! $attendance->check_in_at) {
                DB::table('attendances')->where('id', $attendance->id)->update([
                    'status' => 'hadir',
                    'check_in_at' => Carbon::parse($dateString.' '.$schedule->start_time)->addMinutes(2),
                    'check_out_at' => Carbon::parse($dateString.' '.$schedule->end_time)->subMinutes(2),
                    'verification_status' => 'terverifikasi',
                    'updated_at' => $date->copy()->addDay()->setTime(9, 0),
                ]);
                $attendance = DB::table('attendances')->where('id', $attendance->id)->first();
            }

            $this->insertOnce('attendance_corrections', [
                'attendance_id' => $attendance->id,
                'reason' => $reason,
            ], [
                'requested_check_out' => '16:00:00',
                'requested_by' => $this->userByEmployee[$employee->id] ?? null,
                'original_check_in' => $attendance->check_in_at,
                'original_check_out' => $attendance->check_out_at,
                'leader_note' => 'Pemeriksaan awal oleh Leader selesai; diteruskan kepada Supervisor (alur simulasi).',
                'status' => $status,
                'reviewed_by' => $this->supervisorUserFor($employee->id),
                'reviewed_at' => $date->copy()->addDays(2)->setTime(10, 0),
                'decision_note' => $status === 'disetujui' ? 'Koreksi disetujui setelah pemeriksaan.' : 'Koreksi ditolak karena bukti tidak cukup.',
                'created_at' => $date->copy()->addDay()->setTime(8, 0),
                'updated_at' => $date->copy()->addDays(2)->setTime(10, 0),
            ]);

            if ($status === 'disetujui') {
                DB::table('attendances')->where('id', $attendance->id)->update([
                    'check_out_at' => Carbon::parse($dateString.' 16:00:00')->toDateTimeString(),
                    'status' => 'hadir',
                    'verification_status' => 'terverifikasi',
                    'reviewed_by' => $this->supervisorUserFor($employee->id),
                    'reviewed_at' => $date->copy()->addDays(2)->setTime(10, 0),
                    'exception_reason' => 'Koreksi absensi disetujui (data simulasi).',
                    'updated_at' => $date->copy()->addDays(2)->setTime(10, 0),
                ]);
            }
        }

        // Satu koreksi aktif untuk tanggal beberapa hari terakhir.
        $employee = $this->workers[11 % count($this->workers)];
        $recent = $this->today->copy()->subDays(2);
        while ($recent->isSunday()) {
            $recent->subDay();
        }
        $schedule = DB::table('schedules')->where('employee_id', $employee->id)->where('work_date', $recent->toDateString())->first();
        if ($schedule) {
            $attendance = DB::table('attendances')->where('schedule_id', $schedule->id)->first();
            if ($attendance && ! DB::table('attendance_corrections')->where('attendance_id', $attendance->id)->where('status', 'like', 'menunggu_%')->exists()) {
                DB::table('attendances')->where('id', $attendance->id)->update([
                    'status' => 'hadir',
                    'check_in_at' => $attendance->check_in_at ?: Carbon::parse($recent->toDateString().' '.$schedule->start_time)->addMinutes(3),
                    'check_out_at' => null,
                    'verification_status' => 'menunggu',
                    'updated_at' => now(),
                ]);
                $this->insertOnce('attendance_corrections', [
                    'attendance_id' => $attendance->id,
                    'reason' => 'Perangkat tidak menyimpan waktu check-out; mohon koreksi berdasarkan jadwal.',
                ], [
                    'requested_check_out' => '16:00:00',
                    'requested_by' => $this->userByEmployee[$employee->id] ?? null,
                    'original_check_in' => $attendance->check_in_at,
                    'original_check_out' => null,
                    'status' => 'menunggu_leader',
                    'created_at' => now()->subHours(6),
                    'updated_at' => now()->subHours(6),
                ]);
            }
        }
    }

    private function createOvertimeHistory(): void
    {
        $past = [
            ['2026-09-21', 2, 'terverifikasi'],
            ['2026-09-28', 5, 'ditolak'],
            ['2026-10-12', 8, 'terverifikasi'],
            ['2026-10-22', 10, 'terverifikasi'],
            ['2026-11-09', 13, 'terverifikasi'],
            ['2026-11-23', 16, 'ditolak'],
        ];

        foreach ($past as [$dateString, $workerIndex, $status]) {
            $date = Carbon::parse($dateString);
            if ($date->lt($this->from) || $date->gt($this->today)) {
                continue;
            }
            $employee = $this->workers[$workerIndex % count($this->workers)];
            $locationId = $this->employeeLocation[$employee->id];
            $isVerified = $status === 'terverifikasi';
            $this->insertOnce('overtimes', [
                'employee_id' => $employee->id,
                'work_location_id' => $locationId,
                'work_date' => $dateString,
                'start_time' => '16:00:00',
                'end_time' => '18:00:00',
                'reason' => 'Dukungan kebersihan tambahan setelah kegiatan klien (simulasi).',
            ], [
                'status' => $status,
                'requested_by' => $this->userByEmployee[$employee->id] ?? null,
                'accepted_at' => $date->copy()->subDay()->setTime(14, 0),
                'leader_note' => 'Kebutuhan lembur diperiksa oleh Leader (alur simulasi).',
                'approved_by' => $this->supervisorUserFor($employee->id),
                'approved_at' => $date->copy()->setTime(10, 0),
                'actual_start' => $isVerified ? '16:00:00' : null,
                'actual_end' => $isVerified ? '18:00:00' : null,
                'actual_break_minutes' => 0,
                'verified_by' => $isVerified ? $this->supervisorUserFor($employee->id) : null,
                'verified_at' => $isVerified ? $date->copy()->addDay()->setTime(9, 0) : null,
                'reviewed_by' => $this->supervisorUserFor($employee->id),
                'reviewed_at' => $date->copy()->setTime(10, 0),
                'decision_note' => $isVerified ? 'Jam aktual sesuai catatan lokasi.' : 'Pengajuan tidak disetujui karena kebutuhan tenaga tidak mencukupi.',
                'created_at' => $date->copy()->subDay()->setTime(12, 0),
                'updated_at' => $date->copy()->addDay()->setTime(9, 0),
            ]);
        }

        $pendingCases = [
            [1, 'menunggu_leader', '16:00:00', '18:00:00', null, 'Kegiatan klien membutuhkan pembersihan tambahan.'],
            [4, 'menunggu_verifikasi', '16:00:00', '18:00:00', ['16:05:00', '18:10:00'], 'Jam aktual sudah dicatat dan menunggu verifikasi.'],
            [7, 'menunggu_karyawan', '14:00:00', '16:00:00', null, 'Penugasan lembur menunggu konfirmasi karyawan.'],
        ];
        foreach ($pendingCases as [$workerIndex, $status, $start, $end, $actual, $reason]) {
            $employee = $this->workers[$workerIndex % count($this->workers)];
            $locationId = $this->employeeLocation[$employee->id];
            $isAwaitingEmployee = $status === 'menunggu_karyawan';
            $isAwaitingVerification = $status === 'menunggu_verifikasi';
            $workDate = $isAwaitingVerification
                ? $this->nextWorkday($this->today->copy()->subDay())->toDateString()
                : $this->nextWorkday($this->today->copy()->addDay())->toDateString();
            $this->insertOnce('overtimes', [
                'employee_id' => $employee->id,
                'work_location_id' => $locationId,
                'work_date' => $workDate,
                'start_time' => $start,
                'end_time' => $end,
                'reason' => $reason,
            ], [
                'status' => $status,
                'requested_by' => $isAwaitingEmployee ? ($this->leaderUserFor($employee->id) ?? $this->actors['leader'] ?? $this->actors['admin']) : ($this->userByEmployee[$employee->id] ?? null),
                'accepted_at' => $isAwaitingEmployee ? null : ($isAwaitingVerification ? Carbon::parse($workDate)->subDays(2)->setTime(11, 0) : now()->subHours(4)),
                'approved_by' => $isAwaitingVerification ? $this->supervisorUserFor($employee->id) : null,
                'approved_at' => $isAwaitingVerification ? Carbon::parse($workDate)->subDay()->setTime(11, 0) : null,
                'reviewed_by' => $isAwaitingVerification ? $this->supervisorUserFor($employee->id) : null,
                'reviewed_at' => $isAwaitingVerification ? Carbon::parse($workDate)->subDay()->setTime(11, 0) : null,
                'leader_note' => $isAwaitingVerification ? 'Disetujui melalui alur Leader dan Supervisor.' : null,
                'actual_start' => $isAwaitingVerification ? ($actual[0] ?? null) : null,
                'actual_end' => $isAwaitingVerification ? ($actual[1] ?? null) : null,
                'actual_break_minutes' => 0,
                'created_at' => $isAwaitingVerification ? Carbon::parse($workDate)->subDays(2)->setTime(10, 0) : now()->subHours(5),
                'updated_at' => now()->subHours(1),
            ]);
        }
    }

    private function createTransportBackupHistory(): void
    {
        $past = [
            ['2026-09-18', 3, 1, 'terverifikasi'],
            ['2026-10-07', 6, 2, 'terverifikasi'],
            ['2026-10-26', 9, 4, 'ditolak'],
            ['2026-11-11', 12, 5, 'terverifikasi'],
            ['2026-11-20', 15, 9, 'terverifikasi'],
        ];

        foreach ($past as [$dateString, $workerIndex, $targetIndex, $status]) {
            $date = Carbon::parse($dateString);
            if ($date->lt($this->from) || $date->gt($this->today)) {
                continue;
            }
            $employee = $this->workers[$workerIndex % count($this->workers)];
            $fromLocation = $this->employeeLocation[$employee->id];
            $toLocation = (int) $this->locations[$targetIndex]->id;
            if ($fromLocation === $toLocation) {
                $toLocation = (int) $this->locations[($targetIndex + 1) % 10]->id;
            }
            $verified = $status === 'terverifikasi';
            $this->insertOnce('backup_assignments', [
                'employee_id' => $employee->id,
                'from_location_id' => $fromLocation,
                'to_location_id' => $toLocation,
                'work_date' => $dateString,
            ], [
                'status' => $status,
                'reason' => 'Dukungan petugas sementara pada lokasi lain (simulasi).',
                'requested_by' => $this->userByEmployee[$employee->id] ?? null,
                'leader_note' => 'Permintaan back-up diperiksa Leader sebelum keputusan Supervisor (alur simulasi).',
                'approved_by' => $verified ? $this->supervisorUserFor($employee->id) : null,
                'reviewed_by' => $this->supervisorUserFor($employee->id),
                'reviewed_at' => $date->copy()->addDay()->setTime(10, 0),
                'verified_by' => $verified ? $this->supervisorUserFor($employee->id) : null,
                'decision_note' => $verified ? 'Kehadiran back-up telah dikonfirmasi.' : 'Permintaan ditolak karena kebutuhan lokasi asal.',
                'created_at' => $date->copy()->subDay()->setTime(11, 0),
                'updated_at' => $date->copy()->addDay()->setTime(10, 0),
            ]);
        }

        $employee = $this->workers[18 % count($this->workers)];
        $fromLocation = $this->employeeLocation[$employee->id];
        $toLocation = (int) $this->locations[9]->id;
        if ($fromLocation === $toLocation) {
            $toLocation = (int) $this->locations[8]->id;
        }

        $this->insertOnce('backup_assignments', [
            'employee_id' => $employee->id,
            'from_location_id' => $fromLocation,
            'to_location_id' => $toLocation,
            'work_date' => $this->nextWorkday($this->today->copy()->addDays(2))->toDateString(),
        ], [
            'status' => 'menunggu_leader',
            'reason' => 'Permintaan dukungan petugas untuk jadwal cabang.',
            'requested_by' => $this->userByEmployee[$employee->id] ?? null,
            'created_at' => now()->subHours(4),
            'updated_at' => now()->subHours(4),
        ]);

        $employee2 = $this->workers[19 % count($this->workers)];
        $from2 = $this->employeeLocation[$employee2->id];
        $to2 = (int) $this->locations[8]->id;
        if ($from2 === $to2) {
            $to2 = (int) $this->locations[7]->id;
        }
        $this->insertOnce('backup_assignments', [
            'employee_id' => $employee2->id,
            'from_location_id' => $from2,
            'to_location_id' => $to2,
            'work_date' => $this->nextWorkday($this->today->copy()->addDays(4))->toDateString(),
        ], [
            'status' => 'disetujui',
            'reason' => 'Penempatan back-up disetujui, menunggu konfirmasi kehadiran.',
            'requested_by' => $this->userByEmployee[$employee2->id] ?? null,
            'approved_by' => $this->supervisorUserFor($employee2->id),
            'leader_note' => 'Direkomendasikan Leader sebelum disetujui Supervisor.',
            'reviewed_by' => $this->supervisorUserFor($employee2->id),
            'reviewed_at' => now()->subHours(2),
            'decision_note' => 'Silakan konfirmasi kehadiran setelah bertugas.',
            'created_at' => now()->subHours(5),
            'updated_at' => now()->subHours(2),
        ]);
    }

    private function prepareSalaryAndTransportRates(): void
    {
        $financeId = $this->actors['keuangan'] ?? null;
        $demoFrom = $this->from->toDateString();
        $demoUntil = $this->today->copy()->endOfMonth()->toDateString();

        // Selain tim aktif, pastikan semua orang yang memiliki jadwal historis juga punya profil.
        $scheduledIds = DB::table('schedules')->whereBetween('work_date', [$demoFrom, $demoUntil])->distinct()->pluck('employee_id');
        $operationalStaff = collect(array_merge($this->supervisors, $this->leaders, $this->workers))
            ->merge(DB::table('employees')->whereIn('id', $scheduledIds)->get())
            ->unique('id')->values();

        foreach ($operationalStaff as $employee) {
            $position = Str::lower((string) $employee->position);
            if (str_contains($position, 'supervisor') || str_contains($position, 'spv')) {
                [$base, $fixed, $variable, $pattern] = [4800000, 750000, 300000, 5];
            } elseif (str_contains($position, 'leader')) {
                [$base, $fixed, $variable, $pattern] = [3800000, 500000, 250000, 6];
            } else {
                [$base, $fixed, $variable, $pattern] = [3150000, 400000, 200000, 6];
            }

            // Arsipkan profil sebelum rentang demo, lalu gunakan satu profil demo yang konsisten
            // untuk September–Desember agar payroll tidak tercampur nilai lama.
            DB::table('salary_profiles')->where('employee_id', $employee->id)
                ->where('effective_from', '<', $demoFrom)
                ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $demoFrom))
                ->update(['effective_to' => Carbon::parse($demoFrom)->subDay()->toDateString(), 'updated_at' => now()]);

            DB::table('salary_profiles')->where('employee_id', $employee->id)
                ->where('effective_from', '>=', $demoFrom)
                ->delete();

            DB::table('salary_profiles')->insert([
                'employee_id' => $employee->id,
                'base_salary' => $base,
                'fixed_allowance' => $fixed,
                'variable_allowance' => $variable,
                'work_pattern' => $pattern,
                'effective_from' => $demoFrom,
                'effective_to' => null,
                'note' => 'NILAI SIMULASI DEMO - bukan data resmi perusahaan; wajib diganti melalui Profil Gaji.',
                'created_by' => $financeId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Dua lokasi terakhir sengaja belum memiliki tarif supaya status belum diatur terlihat.
        $locationIds = collect($this->locations)->pluck('id');
        DB::table('transport_rates')->whereIn('work_location_id', $locationIds)->delete();

        foreach (array_slice($this->locations, 0, 8) as $index => $location) {
            DB::table('transport_rates')->insert([
                'work_location_id' => $location->id,
                'amount' => 18000 + ($index * 2000),
                'effective_from' => $demoFrom,
                'updated_by' => $financeId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Pejabat kantor yang tidak memiliki jadwal lapangan tidak dimasukkan ke profil demo.
        // Bila suatu saat mereka memiliki jadwal, profil yang dibuat di atas tetap dipertahankan agar payroll tidak memiliki item bernilai nol.
    }

    private function resolveHistoricalBacklog(): void
    {
        $historicalEnd = $this->today->copy()->startOfMonth()->subDay()->toDateString();
        $supervisorUser = $this->actors['supervisor'] ?? $this->actors['direktur'] ?? null;

        $pendingAttendanceIds = DB::table('attendances as a')->join('schedules as s', 's.id', '=', 'a.schedule_id')
            ->whereBetween('s.work_date', [$this->from->toDateString(), $historicalEnd])
            ->where('a.status', 'hadir')->whereIn('a.verification_status', ['menunggu', 'pengecualian'])
            ->pluck('a.id');
        if ($pendingAttendanceIds->isNotEmpty()) {
            DB::table('attendances')->whereIn('id', $pendingAttendanceIds)->update([
                'verification_status' => 'terverifikasi',
                'reviewed_by' => $supervisorUser,
                'reviewed_at' => now()->subDays(3),
                'review_note' => 'Verifikasi historis untuk penutupan periode (data demo).',
                'updated_at' => now()->subDays(3),
            ]);
        }

        // Pengajuan lama pada Sep-Nov telah diputuskan; yang masih berjalan disisakan pada Desember.
        $correctionIds = DB::table('attendance_corrections as c')
            ->join('attendances as a', 'a.id', '=', 'c.attendance_id')
            ->join('schedules as s', 's.id', '=', 'a.schedule_id')
            ->whereBetween('s.work_date', [$this->from->toDateString(), $historicalEnd])
            ->whereIn('c.status', ['menunggu_leader', 'menunggu_supervisor', 'diajukan'])
            ->pluck('c.id');
        if ($correctionIds->isNotEmpty()) {
            DB::table('attendance_corrections')->whereIn('id', $correctionIds)->update([
                'status' => 'ditolak',
                'reviewed_by' => $supervisorUser,
                'reviewed_at' => now()->subDays(2),
                'decision_note' => 'Pengajuan lama ditutup pada penutupan periode historis (data demo).',
                'updated_at' => now()->subDays(2),
            ]);
        }

        DB::table('leave_requests')
            ->whereIn('status', ['menunggu_leader', 'menunggu_supervisor', 'diajukan'])
            ->where('start_date', '<=', $historicalEnd)
            ->where('end_date', '>=', $this->from->toDateString())
            ->update([
                'status' => 'disetujui',
                'reviewed_by' => $supervisorUser,
                'reviewed_at' => now()->subDays(2),
                'decision_note' => 'Disetujui pada penutupan periode historis (data demo).',
                'updated_at' => now()->subDays(2),
            ]);

        DB::table('overtimes')->whereIn('status', ['menunggu_karyawan', 'menunggu_leader', 'menunggu_supervisor', 'menunggu_verifikasi', 'diajukan', 'disetujui'])
            ->whereBetween('work_date', [$this->from->toDateString(), $historicalEnd])
            ->update([
                'status' => 'terverifikasi',
                'approved_by' => $supervisorUser,
                'approved_at' => now()->subDays(2),
                'verified_by' => $supervisorUser,
                'verified_at' => now()->subDays(2),
                'reviewed_by' => $supervisorUser,
                'reviewed_at' => now()->subDays(2),
                'actual_start' => DB::raw('COALESCE(actual_start, start_time)'),
                'actual_end' => DB::raw('COALESCE(actual_end, end_time)'),
                'decision_note' => 'Jam aktual diverifikasi saat penutupan periode historis (data demo).',
                'updated_at' => now()->subDays(2),
            ]);

        DB::table('backup_assignments')->whereIn('status', ['menunggu_leader', 'menunggu_supervisor', 'diajukan', 'disetujui'])
            ->whereBetween('work_date', [$this->from->toDateString(), $historicalEnd])
            ->update([
                'status' => 'terverifikasi',
                'approved_by' => $supervisorUser,
                'verified_by' => $supervisorUser,
                'reviewed_by' => $supervisorUser,
                'reviewed_at' => now()->subDays(2),
                'decision_note' => 'Kehadiran back-up dikonfirmasi saat penutupan periode historis (data demo).',
                'updated_at' => now()->subDays(2),
            ]);
    }

    private function preparePayrollPeriods(): void
    {
        $directorId = $this->actors['direktur'] ?? null;
        $financeId = $this->actors['keuangan'] ?? null;

        $periods = [
            [2026, 9, 'paid', '2026-10-02 10:00:00', '2026-10-03 15:00:00', '2026-10-05', 'DEMO-TRF-2026-09'],
            [2026, 10, 'approved', '2026-11-03 10:00:00', '2026-11-04 15:00:00', null, null],
            [2026, 11, 'review', '2026-12-04 10:00:00', null, null, null],
        ];

        foreach ($periods as [$year, $month, $status, $submittedAt, $approvedAt, $paidAt, $reference]) {
            $id = DB::table('payroll_periods')->where(['year' => $year, 'month' => $month])->value('id');
            if (! $id) {
                $id = DB::table('payroll_periods')->insertGetId([
                    'year' => $year,
                    'month' => $month,
                    'status' => 'draft',
                    'created_by' => $financeId,
                    'created_at' => Carbon::create($year, $month, 1)->addDays(1)->setTime(9, 0),
                    'updated_at' => now(),
                ]);
            }

            $period = DB::table('payroll_periods')->find($id);
            Payroll::calculate($period);
            $period = DB::table('payroll_periods')->find($id);
            $blockers = Payroll::blockers($period);
            if ($blockers) {
                throw new \RuntimeException(sprintf(
                    'Payroll demo %04d-%02d belum dapat mencapai status %s: %s',
                    $year,
                    $month,
                    $status,
                    implode(' ', $blockers),
                ));
            }

            $calculatedAt = Carbon::parse($submittedAt)->subHours(1);
            $lastActivity = Carbon::parse($paidAt ?: ($approvedAt ?: $submittedAt));
            DB::table('payroll_periods')->where('id', $id)->update([
                'status' => $status,
                'calculated_at' => $calculatedAt,
                'submitted_at' => $submittedAt,
                'approved_by' => $approvedAt ? $directorId : null,
                'approved_at' => $approvedAt,
                'paid_at' => $paidAt,
                'payment_ref' => $reference,
                'locked_at' => $paidAt ? Carbon::parse($paidAt)->endOfDay() : null,
                'created_by' => $financeId,
                'updated_at' => $lastActivity,
            ]);
            DB::table('payroll_items')->where('payroll_period_id', $id)->update([
                'created_at' => $calculatedAt,
                'updated_at' => $calculatedAt,
            ]);

            $this->auditRefs['payroll_'.$month] = (int) $id;
        }

        // Periode Desember dibuat, tetapi tetap draft dan belum dihitung karena bulan masih berjalan.
        DB::table('payroll_periods')->updateOrInsert(
            ['year' => 2026, 'month' => 12],
            [
                'status' => 'draft',
                'calculated_at' => null,
                'submitted_at' => null,
                'approved_by' => null,
                'approved_at' => null,
                'paid_at' => null,
                'payment_ref' => null,
                'locked_at' => null,
                'created_by' => $financeId,
                'created_at' => '2026-12-01 09:00:00',
                'updated_at' => now(),
            ],
        );
        $decemberId = DB::table('payroll_periods')->where(['year' => 2026, 'month' => 12])->value('id');
        DB::table('payroll_items')->where('payroll_period_id', $decemberId)->delete();
    }

    private function validateDemoDataset(): void
    {
        $locationIds = collect($this->locations)->pluck('id');
        if ($locationIds->count() !== 10) {
            throw new \RuntimeException('Validasi gagal: jumlah lokasi demo bukan sepuluh.');
        }

        $incompleteSites = DB::table('work_locations')->whereIn('id', $locationIds)
            ->where(fn ($q) => $q->whereNull('latitude')->orWhereNull('longitude')->orWhereNull('address'))
            ->count();
        if ($incompleteSites > 0) {
            throw new \RuntimeException('Validasi gagal: ada lokasi demo yang belum memiliki alamat atau koordinat kawasan.');
        }

        $activeAssignments = DB::table('assignments')->where('status', 'aktif')->whereIn('work_location_id', $locationIds);
        $leaderCount = (clone $activeAssignments)->pluck('leader_id')->filter()->unique()->count();
        $supervisorCount = (clone $activeAssignments)->pluck('supervisor_id')->filter()->unique()->count();
        if ($leaderCount !== 10 || $supervisorCount !== 4) {
            throw new \RuntimeException('Validasi gagal: setiap lokasi harus memiliki Leader dan cakupan Supervisor 3+3+3+1.');
        }

        foreach (['employees', 'clients', 'work_locations'] as $table) {
            $outsideNorthSumatra = DB::table($table)->where(fn ($q) => $q->whereNull('address')->orWhere('address', 'not like', '%Sumatera Utara%'))->count();
            if ($outsideNorthSumatra > 0) {
                throw new \RuntimeException("Validasi gagal: masih ada alamat {$table} yang belum dipindahkan ke wilayah Sumatera Utara.");
            }
        }

        foreach ([9 => 'paid', 10 => 'approved', 11 => 'review', 12 => 'draft'] as $month => $expectedStatus) {
            $actual = DB::table('payroll_periods')->where(['year' => 2026, 'month' => $month])->value('status');
            if ($actual !== $expectedStatus) {
                throw new \RuntimeException("Validasi gagal: status payroll bulan {$month} seharusnya {$expectedStatus}.");
            }
        }

        $decemberId = DB::table('payroll_periods')->where(['year' => 2026, 'month' => 12])->value('id');
        if (DB::table('payroll_items')->where('payroll_period_id', $decemberId)->exists()) {
            throw new \RuntimeException('Validasi gagal: payroll Desember harus tetap draft dan belum memiliki item hitung.');
        }
    }

    private function createPendingRegistrations(): void
    {
        $applicants = [
            1 => ['name' => 'Farhan Akbar', 'email' => 'farhan.akbar@gmail.com'],
            2 => ['name' => 'Nabila Azzahra', 'email' => 'nabila.azzahra@gmail.com'],
        ];

        foreach ($applicants as $index => $applicant) {
            $email = $applicant['email'];
            if (DB::table('users')->where('email', $email)->orWhere('name', $applicant['name'])->exists()) {
                continue;
            }
            DB::table('users')->insert([
                'name' => $applicant['name'],
                'email' => $email,
                'password' => Hash::make(Str::password(24)),
                'role' => 'karyawan',
                'is_active' => false,
                'approval_status' => 'pending',
                'must_change_password' => true,
                'created_at' => now()->subDays(2 + $index),
                'updated_at' => now()->subDays(2 + $index),
            ]);
        }
    }

    private function createNotifications(): void
    {
        $notifications = [
            ['admin', 'Pendaftaran akun menunggu persetujuan', 'Ada dua akun calon karyawan yang perlu diperiksa.', route('pengguna')],
            ['keuangan', 'Profil gaji belum lengkap', 'Periksa profil gaji jajaran kantor dan lengkapi data resmi.', route('profil-gaji')],
            ['keuangan', 'Tarif transport belum lengkap', 'Dua lokasi belum memiliki tarif transport.', route('aturan-gaji')],
            ['direktur', 'Penggajian November menunggu persetujuan', 'Periksa hasil perhitungan sebelum memberikan keputusan.', route('penggajian')],
            ['supervisor', 'Ada absensi dan pengajuan yang menunggu', 'Periksa absensi, izin, lembur, dan penempatan pengganti.', route('pemantauan-absensi')],
            ['leader', 'Ada pengajuan anggota tim', 'Periksa rekomendasi izin dan permintaan lembur anggota.', route('izin')],
        ];

        foreach ($notifications as [$role, $title, $body, $url]) {
            $userId = $this->actors[$role] ?? null;
            if (! $userId) {
                continue;
            }
            DB::table('app_notifications')->insert([
                'user_id' => $userId,
                'title' => $title,
                'body' => $body,
                'url' => $url,
                'read_at' => null,
                'created_at' => now()->subHours(1),
            ]);
        }
    }

    private function createAuditHistory(): void
    {
        $this->auditRefs += [
            'location' => (int) (DB::table('work_locations')->where('code', 'LK-001')->value('id') ?? 1),
            'attendance' => (int) (DB::table('attendances as a')->join('schedules as s', 's.id', '=', 'a.schedule_id')->where('s.work_date', '2026-09-12')->value('a.id') ?? DB::table('attendances')->orderBy('id')->value('id') ?? 1),
            'leave' => (int) (DB::table('leave_requests')->where('start_date', '2026-09-15')->value('id') ?? DB::table('leave_requests')->orderBy('id')->value('id') ?? 1),
            'overtime' => (int) (DB::table('overtimes')->where('work_date', '2026-09-21')->value('id') ?? DB::table('overtimes')->orderBy('id')->value('id') ?? 1),
            'replacement' => (int) (DB::table('replacements')->where('work_date', '2026-09-15')->value('id') ?? DB::table('replacements')->orderBy('id')->value('id') ?? 1),
            'schedule' => (int) (DB::table('schedules')->where('work_date', '2026-10-21')->value('id') ?? DB::table('schedules')->orderBy('id')->value('id') ?? 1),
            'correction' => (int) (DB::table('attendance_corrections')->orderBy('id')->value('id') ?? 1),
            'backup' => (int) (DB::table('backup_assignments')->where('work_date', '2026-11-20')->value('id') ?? DB::table('backup_assignments')->orderBy('id')->value('id') ?? 1),
        ];

        $samples = [
            ['2026-09-09 09:10:00', 'Pembaruan data lokasi demo', 'work_locations', $this->auditRefs['location'], 'admin', null, ['address' => 'Wilayah Sumatera Utara (alamat simulasi)']],
            ['2026-09-12 15:30:00', 'Verifikasi absensi', 'attendances', $this->auditRefs['attendance'], 'supervisor', ['verification_status' => 'menunggu'], ['verification_status' => 'terverifikasi']],
            ['2026-09-18 10:20:00', 'Persetujuan izin', 'leave_requests', $this->auditRefs['leave'], 'supervisor', ['status' => 'menunggu_supervisor'], ['status' => 'disetujui']],
            ['2026-09-23 16:15:00', 'Verifikasi lembur', 'overtimes', $this->auditRefs['overtime'], 'supervisor', ['status' => 'menunggu_verifikasi'], ['status' => 'terverifikasi']],
            ['2026-10-02 10:00:00', 'Ajukan gaji ke Direktur', 'payroll_periods', $this->auditRefs['payroll_9'], 'keuangan', ['status' => 'calculated'], ['status' => 'review']],
            ['2026-10-05 11:00:00', 'Tandai gaji dibayar', 'payroll_periods', $this->auditRefs['payroll_9'], 'keuangan', ['status' => 'approved'], ['status' => 'paid']],
            ['2026-10-13 14:10:00', 'Persetujuan penempatan pengganti', 'replacements', $this->auditRefs['replacement'], 'supervisor', ['verification_status' => 'menunggu'], ['verification_status' => 'terverifikasi']],
            ['2026-10-21 09:25:00', 'Pembaruan jadwal kerja', 'schedules', $this->auditRefs['schedule'], 'admin', null, ['jumlah' => 24]],
            ['2026-11-04 15:00:00', 'Setujui gaji', 'payroll_periods', $this->auditRefs['payroll_10'], 'direktur', ['status' => 'review'], ['status' => 'approved']],
            ['2026-11-12 10:40:00', 'Keputusan koreksi absensi', 'attendance_corrections', $this->auditRefs['correction'], 'supervisor', ['status' => 'menunggu_supervisor'], ['status' => 'disetujui']],
            ['2026-11-19 13:20:00', 'Konfirmasi transport back-up', 'backup_assignments', $this->auditRefs['backup'], 'supervisor', ['status' => 'disetujui'], ['status' => 'terverifikasi']],
            ['2026-12-04 10:00:00', 'Ajukan gaji ke Direktur', 'payroll_periods', $this->auditRefs['payroll_11'], 'keuangan', ['status' => 'calculated'], ['status' => 'review']],
        ];

        foreach ($samples as [$createdAt, $action, $entity, $entityId, $actor, $before, $after]) {
            $userId = $this->actors[$actor] ?? $this->actors['admin'] ?? null;
            DB::table('audit_logs')->insert([
                'user_id' => $userId,
                'action' => $action,
                'entity' => $entity,
                'entity_id' => $entityId,
                'before' => $before ? json_encode($before, JSON_UNESCAPED_UNICODE) : null,
                'after' => $after ? json_encode($after, JSON_UNESCAPED_UNICODE) : null,
                'reason' => 'Aktivitas riwayat simulasi untuk pengujian sistem.',
                'ip_address' => '127.0.0.1',
                'created_at' => $createdAt,
            ]);
        }
    }

    private function insertOnce(string $table, array $identity, array $extra): int
    {
        $query = DB::table($table);
        foreach ($identity as $key => $value) {
            $value === null ? $query->whereNull($key) : $query->where($key, $value);
        }

        $existing = $query->first();
        if ($existing) {
            return (int) $existing->id;
        }

        return (int) DB::table($table)->insertGetId($identity + $extra + ['created_at' => now(), 'updated_at' => now()]);
    }

    private function leaderUserFor(int $employeeId): ?int
    {
        $assignment = DB::table('assignments')->where('employee_id', $employeeId)->where('status', 'aktif')->orderByDesc('id')->first();
        if (! $assignment || ! $assignment->leader_id) {
            return $this->actors['leader'] ?? $this->actors['admin'] ?? null;
        }

        return $this->userByEmployee[$assignment->leader_id] ?? $this->actors['leader'] ?? $this->actors['admin'] ?? null;
    }

    private function supervisorUserFor(int $employeeId): ?int
    {
        $locationId = $this->employeeLocation[$employeeId] ?? null;
        if (! $locationId) {
            return $this->actors['supervisor'] ?? $this->actors['direktur'] ?? null;
        }
        $assignment = DB::table('assignments')->where('employee_id', $employeeId)->where('status', 'aktif')->orderByDesc('id')->first();
        if (! $assignment || ! $assignment->supervisor_id) {
            return $this->actors['supervisor'] ?? $this->actors['direktur'] ?? null;
        }

        return $this->userByEmployee[$assignment->supervisor_id] ?? $this->actors['supervisor'] ?? $this->actors['direktur'] ?? null;
    }

    private function nextWorkday(Carbon $date): Carbon
    {
        while ($date->isSunday()) {
            $date->addDay();
        }

        return $date;
    }
}
