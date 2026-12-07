@extends('layouts.app')

@section('title', $page['title'])

@section('content')
    @include('partials.page-header')

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white fw-semibold">Perusahaan dan absensi</div>
        <form method="POST" action="{{ route('pengaturan.simpan') }}" class="card-body row g-3">
            @csrf
            @foreach ([
                ['company_name', 'Nama perusahaan', 'text', 12, null],
                ['checkin_open_minutes', 'Check-in dibuka (menit sebelum jadwal)', 'number', 4, null],
                ['checkout_close_minutes', 'Check-out ditutup (menit setelah jadwal selesai)', 'number', 4, null],
                ['late_tolerance_minutes', 'Toleransi terlambat (menit)', 'number', 4, 'Terlambat dihitung bila melewati toleransi.'],
                ['default_radius_m', 'Radius geofence bawaan (meter)', 'number', 4, null],
                ['max_gps_accuracy_m', 'Akurasi GPS maksimum (meter)', 'number', 4, 'Di atas ini lokasi dianggap kurang akurat.'],
                ['contract_reminder_days', 'Pengingat kontrak (hari sebelum berakhir)', 'text', 4, 'Pisahkan dengan koma, contoh 30,7.'],
            ] as [$k, $label, $type, $col, $help])
                <div class="col-md-{{ $col }}">
                    <label class="form-label" for="{{ $k }}">{{ $label }}</label>
                    <input id="{{ $k }}" name="{{ $k }}" type="{{ $type }}" value="{{ old($k, $values[$k]) }}" class="form-control @error($k) is-invalid @enderror" required>
                    @error($k)<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if ($help)<div class="form-text">{{ $help }}</div>@endif
                </div>
            @endforeach
            <div class="col-md-4">
                <label class="form-label" for="photo_enabled">Foto bukti pengerjaan</label>
                <select id="photo_enabled" name="photo_enabled" class="form-select">
                    <option value="1" @selected(old('photo_enabled', $values['photo_enabled']) == 1)>Aktif</option>
                    <option value="0" @selected(old('photo_enabled', $values['photo_enabled']) == 0)>Nonaktif</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="photo_interval_minutes">Interval foto (menit)</label>
                <input id="photo_interval_minutes" name="photo_interval_minutes" type="number" value="{{ old('photo_interval_minutes', $values['photo_interval_minutes']) }}" class="form-control @error('photo_interval_minutes') is-invalid @enderror" required>
                @error('photo_interval_minutes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">Karyawan mengunggah foto sekali tiap interval setelah check-in.</div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="zona">Zona waktu</label>
                <input id="zona" class="form-control" value="{{ config('app.timezone') }}" disabled>
            </div>
            <div class="col-12"><button class="btn btn-primary">Simpan Pengaturan</button></div>
        </form>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">Template shift</div>
        <div class="table-responsive"><table class="table align-middle mb-0 small">
            <thead class="table-light"><tr><th>Nama</th><th>Mulai</th><th>Selesai</th><th>Istirahat (menit)</th><th></th></tr></thead>
            <tbody>
                @foreach ($shifts as $s)
                    <tr>
                        <td><input form="s{{ $s->id }}" name="name" value="{{ $s->name }}" class="form-control form-control-sm" maxlength="30" required></td>
                        <td><input form="s{{ $s->id }}" type="time" name="start_time" value="{{ substr($s->start_time, 0, 5) }}" class="form-control form-control-sm" required></td>
                        <td><input form="s{{ $s->id }}" type="time" name="end_time" value="{{ substr($s->end_time, 0, 5) }}" class="form-control form-control-sm" required></td>
                        <td><input form="s{{ $s->id }}" type="number" name="break_minutes" value="{{ $s->break_minutes }}" min="0" max="240" class="form-control form-control-sm" required></td>
                        <td class="text-end text-nowrap">
                            <button form="s{{ $s->id }}" class="btn btn-sm btn-outline-primary">Simpan</button>
                            <button form="d{{ $s->id }}" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus template shift ini?')">Hapus</button>
                        </td>
                    </tr>
                @endforeach
                <tr class="table-light">
                    <td><input form="sBaru" name="name" class="form-control form-control-sm" placeholder="Shift baru" maxlength="30" required></td>
                    <td><input form="sBaru" type="time" name="start_time" class="form-control form-control-sm" required></td>
                    <td><input form="sBaru" type="time" name="end_time" class="form-control form-control-sm" required></td>
                    <td><input form="sBaru" type="number" name="break_minutes" value="0" min="0" max="240" class="form-control form-control-sm" required></td>
                    <td class="text-end"><button form="sBaru" class="btn btn-sm btn-primary">Tambah</button></td>
                </tr>
            </tbody>
        </table></div>
        <form id="sBaru" method="POST" action="{{ route('pengaturan.shift.simpan') }}">@csrf</form>
        @foreach ($shifts as $s)
            <form id="s{{ $s->id }}" method="POST" action="{{ route('pengaturan.shift.ubah', $s->id) }}">@csrf</form>
            <form id="d{{ $s->id }}" method="POST" action="{{ route('pengaturan.shift.hapus', $s->id) }}">@csrf @method('DELETE')</form>
        @endforeach
    </div>
@endsection
