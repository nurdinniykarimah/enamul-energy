<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'entity', 'entity_id', 'before', 'after', 'reason', 'ip_address'];

    protected function casts(): array
    {
        return ['before' => 'array', 'after' => 'array', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Label tabel database yang dipahami admin. */
    public function entityLabel(): string
    {
        return match ($this->entity) {
            'users' => 'Akun pengguna',
            'employees' => 'Data karyawan',
            'assignments' => 'Penempatan karyawan',
            'attendances' => 'Absensi',
            'attendance_corrections' => 'Koreksi absensi',
            'leave_requests' => 'Pengajuan izin',
            'replacements' => 'Penggantian petugas',
            'overtimes' => 'Lembur',
            'backup_assignments' => 'Penugasan pengganti',
            'schedules' => 'Jadwal kerja',
            'work_locations' => 'Lokasi kerja',
            'clients' => 'Klien',
            'payroll_periods' => 'Periode penggajian',
            'payroll_items' => 'Rincian penggajian',
            'salary_profiles' => 'Profil gaji',
            'transport_rates' => 'Tarif transportasi',
            'shift_templates' => 'Template shift',
            'settings' => 'Pengaturan sistem',
            'work_photos' => 'Foto bukti kerja',
            default => Str::headline(str_replace('_', ' ', (string) $this->entity)),
        };
    }

    /** Aksi teknis diringkas menjadi frasa yang mudah dipahami. */
    public function actionLabel(): string
    {
        return match ($this->action) {
            'Login' => 'Masuk ke sistem',
            'Logout' => 'Keluar dari sistem',
            'Login gagal' => 'Percobaan masuk gagal',
            'Tambah karyawan' => 'Menambahkan karyawan',
            'Ubah karyawan' => 'Memperbarui data karyawan',
            'Ubah status karyawan' => 'Mengubah status kepegawaian',
            'Tambah akun' => 'Membuat akun pengguna',
            'Ubah akun' => 'Memperbarui akun pengguna',
            'Ubah status akun' => 'Mengubah status akun',
            'Reset password' => 'Mereset kata sandi',
            'Tambah jadwal' => 'Menambahkan jadwal kerja',
            'Ubah jadwal' => 'Memperbarui jadwal kerja',
            'Hapus jadwal' => 'Menghapus jadwal kerja',
            'Salin jadwal mingguan' => 'Menyalin jadwal mingguan',
            'Tambah lokasi' => 'Menambahkan lokasi kerja',
            'Ubah lokasi' => 'Memperbarui lokasi kerja',
            'Ubah status lokasi' => 'Mengubah status lokasi kerja',
            'Tambah klien' => 'Menambahkan data klien',
            'Ubah klien' => 'Memperbarui data klien',
            'Ubah status klien' => 'Mengubah status klien',
            'Tambah penempatan' => 'Menambahkan penempatan karyawan',
            'Ubah penempatan' => 'Memperbarui penempatan karyawan',
            'Akhiri penempatan' => 'Mengakhiri penempatan karyawan',
            'Ajukan izin' => 'Mengajukan izin',
            'Ajukan lembur' => 'Mengajukan lembur',
            'Ajukan transport back-up' => 'Mengajukan transport back-up',
            'Usulkan pengganti' => 'Mengusulkan karyawan pengganti',
            'Ajukan koreksi absensi' => 'Mengajukan koreksi absensi',
            'Verifikasi absensi' => 'Memverifikasi absensi',
            'Verifikasi absensi massal' => 'Memverifikasi absensi beberapa karyawan',
            'Tolak absensi' => 'Menolak verifikasi absensi',
            'Check-in' => 'Mencatat kehadiran (check-in)',
            'Check-out' => 'Mencatat kepulangan (check-out)',
            'Verifikasi lembur' => 'Memverifikasi pengajuan lembur',
            'Karyawan menerima lembur' => 'Menerima penugasan lembur',
            'Karyawan menolak lembur' => 'Menolak penugasan lembur',
            'Catat jam aktual lembur' => 'Mencatat jam aktual lembur',
            'Kembalikan jam aktual lembur' => 'Mengembalikan pencatatan jam lembur',
            'Konfirmasi transport back-up' => 'Mengonfirmasi penugasan transport pengganti',
            'Setujui pendaftaran' => 'Menyetujui pendaftaran akun',
            'Tolak pendaftaran' => 'Menolak pendaftaran akun',
            'Buat periode gaji' => 'Membuat periode penggajian',
            'Hitung gaji' => 'Menghitung penggajian',
            'Ajukan gaji ke Direktur' => 'Mengajukan penggajian untuk persetujuan',
            'Setujui gaji' => 'Menyetujui penggajian',
            'Kembalikan gaji ke Keuangan' => 'Mengembalikan penggajian ke Keuangan',
            'Tandai gaji dibayar' => 'Menandai penggajian sudah dibayar',
            'Buka ulang periode gaji' => 'Membuka kembali periode penggajian',
            'Potongan manual gaji' => 'Mengubah potongan gaji',
            'Ubah profil gaji' => 'Memperbarui profil gaji karyawan',
            'Ubah tarif transport' => 'Memperbarui tarif transportasi',
            'Unggah foto bukti pengerjaan' => 'Mengunggah foto bukti pekerjaan',
            'Ubah pengaturan sistem' => 'Memperbarui pengaturan sistem',
            'Simpan template shift' => 'Menyimpan template shift',
            'Hapus template shift' => 'Menghapus template shift',
            'Ganti password' => 'Mengganti kata sandi',
            'Ubah format ID karyawan' => 'Memperbarui format ID karyawan',
            default => $this->dynamicActionLabel(),
        };
    }

    private function dynamicActionLabel(): string
    {
        if (Str::startsWith($this->action, 'Rekomendasi ')) {
            return 'Memberikan rekomendasi: '.Str::after($this->action, 'Rekomendasi ');
        }

        if (Str::startsWith($this->action, 'Keputusan ')) {
            return 'Memberikan keputusan: '.Str::after($this->action, 'Keputusan ');
        }

        return $this->action;
    }

    /**
     * Mengubah snapshot before/after menjadi rincian perubahan tanpa JSON mentah.
     * Setiap elemen berisi label, nilai sebelum, dan nilai sesudah.
     */
    public function changeEntries(): array
    {
        $before = is_array($this->before) ? $this->before : [];
        $after = is_array($this->after) ? $this->after : [];
        $keys = array_values(array_unique([...array_keys($before), ...array_keys($after)]));
        $entries = [];

        foreach ($keys as $key) {
            $old = $before[$key] ?? null;
            $new = $after[$key] ?? null;

            if (array_key_exists($key, $before) && array_key_exists($key, $after) && $old === $new) {
                continue;
            }

            $entries[] = [
                'label' => $this->fieldLabel((string) $key),
                'before' => array_key_exists($key, $before) ? $this->formatValue($key, $old) : null,
                'after' => array_key_exists($key, $after) ? $this->formatValue($key, $new) : null,
            ];
        }

        return $entries;
    }

    private function fieldLabel(string $key): string
    {
        return match ($key) {
            'name' => 'Nama',
            'email' => 'Email',
            'role' => 'Peran akun',
            'employee_id' => 'Karyawan terkait',
            'employee_code' => 'ID karyawan',
            'replacement_employee_id' => 'Karyawan pengganti',
            'leader_id' => 'Leader penanggung jawab',
            'supervisor_id' => 'Supervisor penanggung jawab',
            'work_location_id' => 'Lokasi kerja',
            'from_location_id' => 'Lokasi asal',
            'to_location_id' => 'Lokasi tujuan',
            'client_id' => 'Klien',
            'schedule_id' => 'Jadwal kerja',
            'is_active' => 'Status akun',
            'employment_status' => 'Status kepegawaian',
            'status_effective_date' => 'Tanggal efektif status',
            'phone' => 'Nomor telepon',
            'address' => 'Alamat',
            'position' => 'Jabatan',
            'join_date' => 'Tanggal bergabung',
            'start_date' => 'Tanggal mulai',
            'end_date' => 'Tanggal selesai',
            'paid_at' => 'Tanggal pembayaran',
            'status' => 'Status',
            'year' => 'Tahun',
            'month' => 'Bulan',
            'karyawan' => 'Jumlah karyawan',
            'jumlah' => 'Jumlah data',
            'tanggal' => 'Tanggal',
            'late_minutes' => 'Keterlambatan',
            'early_leave_minutes' => 'Pulang lebih awal',
            'geo' => 'Status lokasi',
            'attendance_id' => 'ID absensi',
            'slot' => 'Urutan foto',
            'manual_deduction' => 'Potongan manual',
            'effective_from' => 'Mulai berlaku',
            'effective_to' => 'Akhir masa berlaku',
            'base_salary' => 'Gaji pokok',
            'fixed_allowance' => 'Tunjangan tetap',
            'variable_allowance' => 'Tunjangan variabel',
            'amount' => 'Nominal',
            'reason' => 'Alasan',
            'note' => 'Catatan',
            'category' => 'Kategori',
            'verification_status' => 'Status verifikasi',
            'work_date' => 'Tanggal kerja',
            'start_time' => 'Jam mulai',
            'end_time' => 'Jam selesai',
            'actual_start' => 'Jam mulai aktual',
            'actual_end' => 'Jam selesai aktual',
            'shift_name' => 'Nama shift',
            'shift_template_id' => 'Template shift',
            'break_minutes' => 'Durasi istirahat',
            'submitted_at' => 'Waktu pengajuan',
            'approved_at' => 'Waktu persetujuan',
            'created_by' => 'Dibuat oleh',
            'updated_by' => 'Diperbarui oleh',
            'approved_by' => 'Disetujui oleh',
            'reviewed_by' => 'Diperiksa oleh',
            'requested_by' => 'Diajukan oleh',
            'actual_start' => 'Jam mulai aktual',
            'actual_end' => 'Jam selesai aktual',
            'sumber' => 'Tanggal jadwal sumber',
            'disalin' => 'Jumlah jadwal disalin',
            'dilewati' => 'Jumlah jadwal dilewati',
            'contact_name' => 'Nama penanggung jawab',
            'approval_status' => 'Status persetujuan',
            'entity_id' => 'ID data',
            default => Str::headline(str_replace('_', ' ', $key)),
        };
    }

    private function formatValue(string $key, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        if (in_array($key, ['is_active'], true)) {
            return (bool) $value ? 'Aktif' : 'Nonaktif';
        }

        if ($key === 'role') {
            return match ((string) $value) {
                'komisaris' => 'Komisaris',
                'direktur' => 'Direktur',
                'admin' => 'Administrasi',
                'keuangan' => 'Keuangan',
                'supervisor' => 'Supervisor Lapangan',
                'leader' => 'Leader Lapangan',
                'karyawan' => 'Karyawan',
                default => (string) $value,
            };
        }

        if ($key === 'employment_status') {
            return match (Str::lower((string) $value)) {
                'active', 'aktif' => 'Aktif',
                'inactive', 'nonaktif' => 'Nonaktif',
                'resigned', 'mengundurkan_diri' => 'Mengundurkan diri',
                'terminated', 'diberhentikan' => 'Diberhentikan',
                default => Str::headline(str_replace('_', ' ', (string) $value)),
            };
        }

        if ($key === 'approval_status') {
            return match (Str::lower((string) $value)) {
                'approved', 'disetujui' => 'Disetujui',
                'pending', 'menunggu' => 'Menunggu persetujuan',
                'rejected', 'ditolak' => 'Ditolak',
                default => Str::headline(str_replace('_', ' ', (string) $value)),
            };
        }

        if ($key === 'status') {
            return match (Str::lower((string) $value)) {
                'active', 'aktif' => 'Aktif',
                'hadir' => 'Hadir',
                'inactive', 'nonaktif' => 'Nonaktif',
                'absen' => 'Tanpa keterangan',
                'approved', 'disetujui' => 'Disetujui',
                'terverifikasi' => 'Terverifikasi',
                'rejected', 'ditolak' => 'Ditolak',
                'pending', 'menunggu', 'review', 'menunggu_leader', 'menunggu_supervisor', 'menunggu_karyawan', 'menunggu_verifikasi' => 'Menunggu proses',
                'diajukan' => 'Diajukan',
                'dibatalkan' => 'Dibatalkan',
                'selesai' => 'Selesai',
                'draft' => 'Draft',
                'calculated' => 'Sudah dihitung',
                'paid', 'dibayar' => 'Sudah dibayar',
                'reopened' => 'Dibuka ulang',
                'sakit' => 'Sakit',
                'izin' => 'Izin',
                default => Str::headline(str_replace('_', ' ', (string) $value)),
            };
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if (is_array($value) || is_object($value)) {
            return collect((array) $value)
                ->map(fn ($item, $itemKey) => Str::headline((string) $itemKey).': '.(is_scalar($item) ? (string) $item : 'detail'))
                ->implode(', ');
        }

        if (in_array($key, ['join_date', 'start_date', 'end_date', 'work_date', 'status_effective_date', 'effective_from', 'effective_to', 'tanggal', 'paid_at'], true)
            && is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}/', $value)) {
            try {
                return \Illuminate\Support\Carbon::parse($value)->format('d/m/Y');
            } catch (\Throwable) {
                // Fall through and show the original value if it is not a date.
            }
        }

        if (str_contains($key, 'deduction') || in_array($key, ['amount', 'base_salary', 'fixed_allowance', 'variable_allowance'], true)) {
            if (is_numeric($value)) {
                return 'Rp '.number_format((float) $value, 0, ',', '.');
            }
        }

        if (in_array($key, ['late_minutes', 'early_leave_minutes'], true) && is_numeric($value)) {
            return (int) $value.' menit';
        }

        return Str::limit((string) $value, 180);
    }

    /** Jangan pernah memasukkan password atau data sensitif ke $before / $after. */
    public static function record(string $action, Model $model, ?array $before = null, ?array $after = null, ?string $reason = null): void
    {
        static::note($action, $model->getTable(), (int) $model->getKey(), $before, $after, $reason);
    }

    /** Versi untuk data yang dikelola lewat query builder. */
    public static function note(string $action, string $entity, int $id, ?array $before = null, ?array $after = null, ?string $reason = null): void
    {
        static::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'entity' => $entity,
            'entity_id' => $id,
            'before' => $before,
            'after' => $after,
            'reason' => $reason,
            'ip_address' => request()->ip(),
        ]);
    }
}
