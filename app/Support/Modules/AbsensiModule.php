<?php

namespace App\Support\Modules;

use App\Models\User;
use App\Support\Notify;
use Illuminate\Support\Facades\DB;

/** Verifikasi absensi oleh Supervisor (Direktur untuk eskalasi). */
class AbsensiModule extends BaseModule
{
    public function slug(): string { return 'pemantauan-absensi'; }

    public function table(): string { return 'attendances'; }

    public function listPartial(): ?string { return 'modul.absensi-verifikasi'; }

    public function actions(User $u, object $rec): array
    {
        if ($rec->status !== 'hadir' || ! in_array($rec->verification_status, ['menunggu', 'pengecualian'], true) || ! $this->isDecider($u, (int) $rec->employee_id)) {
            return [];
        }

        return [
            $this->post('verifikasi', 'Verifikasi', 'success', 'optional'),
            $this->post('tolak', 'Tolak', 'outline-danger', 'required'),
        ];
    }

    public function perform(User $u, object $rec, string $action, ?string $note): string
    {
        $status = $action === 'verifikasi' ? 'terverifikasi' : 'ditolak';

        DB::table('attendances')->where('id', $rec->id)->update([
            'verification_status' => $status, 'review_note' => $note, 'reviewed_by' => $u->id, 'reviewed_at' => now(), 'updated_at' => now(),
        ]);

        $this->audit($status === 'terverifikasi' ? 'Verifikasi absensi' : 'Tolak absensi', $rec->id, ['verification_status' => $rec->verification_status], ['verification_status' => $status], $note);

        if ($status === 'ditolak') {
            Notify::employee((int) $rec->employee_id, 'Absensi ditolak', ($note ?? '').' Ajukan koreksi absensi bila perlu.', route('koreksi-absensi'));
        }

        return $status === 'terverifikasi' ? 'Absensi diverifikasi.' : 'Absensi ditolak.';
    }
}
