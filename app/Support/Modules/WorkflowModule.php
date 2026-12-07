<?php

namespace App\Support\Modules;

use App\Enums\Role;
use App\Models\User;
use App\Support\Notify;
use Illuminate\Support\Facades\DB;

/** Alur: Karyawan mengajukan, Leader merekomendasikan, Supervisor memutuskan (pengajuan Leader langsung ke Supervisor). */
abstract class WorkflowModule extends BaseModule
{
    abstract protected function noun(): string;

    abstract protected function onApproved(object $rec, User $u): void;

    public function actions(User $u, object $rec): array
    {
        $emp = $this->ownerEmployeeId($rec);
        $status = $rec->status;
        $items = [];

        if ($status === 'menunggu_leader' && $this->isLeaderOf($u, $emp)) {
            $items[] = $this->post('rekomendasi_setuju', 'Rekomendasikan', 'success', 'optional');
            $items[] = $this->post('rekomendasi_tolak', 'Tidak Direkomendasikan', 'outline-danger', 'required');
        }

        if ($status === 'menunggu_supervisor' && $this->isDecider($u, $emp)) {
            $items[] = $this->post('setuju', 'Setujui', 'success', 'optional');
            $items[] = $this->post('tolak', 'Tolak', 'outline-danger', 'required');
        }

        if (str_starts_with($status, 'menunggu_') && ($this->myEmployeeId($u) === $emp || ($rec->requested_by ?? null) === $u->id)) {
            $items[] = $this->post('batal', 'Batalkan', 'outline-secondary', 'none', 'Pengajuan akan dibatalkan.');
        }

        if (! empty($rec->attachment)) {
            $items[] = ['type' => 'link', 'label' => 'Lampiran', 'url' => route('lampiran', [$this->table(), $rec->id]), 'blank' => true];
        }

        return $items;
    }

    public function perform(User $u, object $rec, string $action, ?string $note): string
    {
        $emp = $this->ownerEmployeeId($rec);
        $url = route($this->slug());
        $noun = $this->noun();

        if (in_array($action, ['rekomendasi_setuju', 'rekomendasi_tolak'], true)) {
            $text = ($action === 'rekomendasi_setuju' ? 'Direkomendasikan Leader' : 'Tidak direkomendasikan Leader').($note ? ": $note" : '');
            $this->persist(['status' => 'menunggu_supervisor', 'leader_note' => $text], $rec);
            $this->audit("Rekomendasi $noun", $rec->id, ['status' => $rec->status], ['status' => 'menunggu_supervisor'], $note);
            Notify::deciders($emp, "$noun menunggu keputusan", $text, $url);

            return 'Rekomendasi tersimpan dan diteruskan ke Supervisor.';
        }

        $map = ['setuju' => 'disetujui', 'tolak' => 'ditolak', 'batal' => 'dibatalkan'];
        $status = $map[$action];
        $data = ['status' => $status];

        if ($action !== 'batal') {
            $data += ['decision_note' => $note, 'reviewed_by' => $u->id, 'reviewed_at' => now()];
        }

        DB::transaction(function () use ($rec, $data, $u, $action) {
            $this->persist($data, $rec);

            if ($action === 'setuju') {
                $this->onApproved($rec, $u);
            }
        });

        $this->audit("Keputusan $noun: $status", $rec->id, ['status' => $rec->status], ['status' => $status], $note);

        if ($action !== 'batal') {
            Notify::employee($emp, "$noun {$status}", $note, $url);
        }

        return "$noun ".strtolower(\App\Support\Labels::status($status)).'.';
    }

    /** Status awal pengajuan: lewat Leader bila pengaju Karyawan dan Leadernya punya akun. */
    protected function initialStatus(User $u, int $employeeId): string
    {
        return $u->role === Role::Karyawan && Notify::leaderUser($employeeId) ? 'menunggu_leader' : 'menunggu_supervisor';
    }

    protected function notifyNew(string $status, int $employeeId, string $title, ?string $body = null): void
    {
        $url = route($this->slug());

        $status === 'menunggu_leader'
            ? Notify::users([Notify::leaderUser($employeeId)], $title, $body, $url)
            : Notify::deciders($employeeId, $title, $body, $url);
    }
}
