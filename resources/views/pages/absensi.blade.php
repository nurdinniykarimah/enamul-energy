@extends('layouts.app')

@section('title', $page['title'])

@section('content')
    @include('partials.page-header')

    @php
        $now = now();
        $slots = $slots ?? collect();
    @endphp

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <div class="text-center">
                <div class="text-secondary">Jam server (WIB)</div>
                <div class="display-5 fw-bold" id="jamServer" data-waktu="{{ now()->getTimestampMs() }}">{{ now()->format('H:i:s') }}</div>
            </div>

            @forelse ($slots as $slot)
                @php
                    $state = \App\Support\Attendance::state($slot, $now);
                    $tampil = $slot->work_date === today()->toDateString() || in_array($state, ['checkin', 'checkout'], true);
                @endphp
                @continue(! $tampil)

                <div class="border rounded p-3 mt-3">
                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <div>
                            <strong>{{ $slot->shift_name }}</strong>, {{ substr($slot->start_time, 0, 5) }} - {{ substr($slot->end_time, 0, 5) }}
                            <span class="text-secondary">({{ \Carbon\Carbon::parse($slot->work_date)->format('d/m/Y') }})</span><br>
                            <span class="text-secondary">{{ $slot->location }}</span>
                        </div>
                        <span class="badge text-bg-{{ in_array($state, ['checkin', 'checkout']) ? 'primary' : (in_array($state, ['terlewat', 'checkout_lewat']) ? 'danger' : 'secondary') }} align-self-start">
                            {{ \App\Support\Attendance::stateLabel($state) }}
                        </span>
                    </div>
                    <div class="small text-secondary mt-2">
                        Check-in: {{ $slot->check_in_at ? substr($slot->check_in_at, 11, 5) : 'belum' }}
                        @if ($slot->late_minutes) (terlambat {{ $slot->late_minutes }} menit) @endif
                        | Check-out: {{ $slot->check_out_at ? substr($slot->check_out_at, 11, 5) : 'belum' }}
                    </div>

                    @if ($state === 'checkin' || $state === 'checkout')
                        <form method="POST" action="{{ route($state === 'checkin' ? 'absensi.checkin' : 'absensi.checkout') }}" data-geo class="mt-3">
                            @csrf
                            <input type="hidden" name="lat"><input type="hidden" name="lng"><input type="hidden" name="accuracy">

                            @if (session('need_exception'))
                                <div class="mb-2">
                                    <label class="form-label" for="exc{{ $slot->schedule_id }}">Alasan pengecualian lokasi</label>
                                    <textarea id="exc{{ $slot->schedule_id }}" name="exception_reason" class="form-control" rows="2" maxlength="500" required>{{ old('exception_reason') }}</textarea>
                                    <div class="form-text">Pengecualian akan diperiksa Supervisor sebelum dihitung.</div>
                                </div>
                            @endif
                            @if (session('need_early'))
                                <div class="mb-2">
                                    <label class="form-label" for="early{{ $slot->schedule_id }}">Alasan pulang lebih awal</label>
                                    <textarea id="early{{ $slot->schedule_id }}" name="early_leave_reason" class="form-control" rows="2" maxlength="500" required>{{ old('early_leave_reason') }}</textarea>
                                </div>
                            @endif

                            <button type="submit" class="btn btn-{{ $state === 'checkin' ? 'primary' : 'outline-primary' }} px-4">
                                {{ $state === 'checkin' ? 'Check-in' : 'Check-out' }}
                            </button>
                        </form>
                    @elseif (in_array($state, ['terlewat', 'checkout_lewat']))
                        <a href="{{ route('form.create', 'koreksi-absensi') }}" class="btn btn-sm btn-outline-danger mt-3">Ajukan Koreksi Absensi</a>
                    @endif
                </div>
            @empty
                <p class="text-center text-secondary mt-3 mb-0">Tidak ada jadwal untuk Anda hari ini.</p>
            @endforelse

            <p class="small text-secondary mt-3 mb-0">Lokasi GPS hanya diminta saat Anda menekan tombol dan tidak dilacak terus-menerus. Waktu dicatat oleh server.</p>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white fw-semibold">Streak kehadiran 30 hari terakhir</div>
        <div class="card-body">@include('partials.streak', ['rows' => $streakRows, 'dates' => $streakDates])</div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">Riwayat absensi saya</div>
        @include('partials.table', ['columns' => $page['columns'], 'rows' => $rows])
        @if ($paginator && $paginator->hasPages())
            <div class="card-footer bg-white">{{ $paginator->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>

    <script>
        document.querySelectorAll('form[data-geo]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (form.dataset.ready) { return; }
                event.preventDefault();
                var button = form.querySelector('button[type=submit]');
                button.disabled = true;
                button.textContent = 'Mengambil lokasi...';
                var send = function (position) {
                    if (position) {
                        form.elements.lat.value = position.coords.latitude;
                        form.elements.lng.value = position.coords.longitude;
                        form.elements.accuracy.value = position.coords.accuracy;
                    }
                    form.dataset.ready = '1';
                    form.submit();
                };
                if (!navigator.geolocation) { return send(null); }
                navigator.geolocation.getCurrentPosition(send, function () { send(null); }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
            });
        });
    </script>
@endsection
