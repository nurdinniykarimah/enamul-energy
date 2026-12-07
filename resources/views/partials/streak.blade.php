{{-- $rows: [['name','days'=>[tanggal=>['code','tip']]]], $dates: daftar tanggal Y-m-d --}}
@once
    <style>
        .sk-grid { display: grid; gap: 4px 5px; align-items: center; }
        .sk { width: 22px; height: 22px; border-radius: 5px; display: inline-block; }
        .sk-h { text-align: center; line-height: 1.1; font-size: 10px; color: #6c757d; }
        .sk-h b { display: block; font-size: 11px; color: #212529; font-weight: 600; }
        .sk-h.we { color: #dc3545; }
        .sk-h.today b { background: #0d6efd; color: #fff; border-radius: 4px; }
        .sk-m { font-size: 11px; font-weight: 600; color: #0b1f3a; white-space: nowrap; overflow: visible; }
        .sk.today { outline: 2px solid #0d6efd; outline-offset: 1px; }
        .sk-hadir { background: #198754; }
        .sk-izin { background: #ffc107; }
        .sk-absen { background: #dc3545; }
        .sk-belum { background: #fff; border: 2px dashed #adb5bd; }
        .sk-libur { background: #e9ecef; }
        .sk-legend .sk { width: 12px; height: 12px; vertical-align: -1px; margin-right: 4px; }
    </style>
@endonce

<div class="small text-secondary sk-legend mb-2">
    <span class="me-3"><span class="sk sk-hadir"></span>Hadir</span>
    <span class="me-3"><span class="sk sk-izin"></span>Sakit/izin/cuti</span>
    <span class="me-3"><span class="sk sk-absen"></span>Tanpa keterangan</span>
    <span class="me-3"><span class="sk sk-belum"></span>Belum</span>
    <span><span class="sk sk-libur"></span>Tidak ada jadwal</span>
</div>

@if (count($rows) === 0)
    <div class="text-secondary py-4 text-center">Belum ada jadwal pada rentang ini.</div>
@else
    <div class="overflow-auto">
        @php
            $hari = ['M', 'S', 'S', 'R', 'K', 'J', 'S']; // Minggu..Sabtu (Carbon dayOfWeek 0..6)
            $todayStr = today()->toDateString();
        @endphp
        <div class="sk-grid" style="grid-template-columns: minmax(120px, 190px) repeat({{ count($dates) }}, 22px);">
            {{-- Baris bulan --}}
            <div></div>
            @foreach ($dates as $i => $date)
                @php $c = \Carbon\Carbon::parse($date); @endphp
                <div class="sk-m">{{ $i === 0 || $c->day === 1 ? $c->translatedFormat('M Y') : '' }}</div>
            @endforeach
            {{-- Baris tanggal --}}
            <div class="small text-secondary">Tanggal</div>
            @foreach ($dates as $date)
                @php $c = \Carbon\Carbon::parse($date); @endphp
                <div class="sk-h {{ $c->isWeekend() ? 'we' : '' }} {{ $date === $todayStr ? 'today' : '' }}" title="{{ $c->translatedFormat('l, d F Y') }}">{{ $hari[$c->dayOfWeek] }}<b>{{ $c->day }}</b></div>
            @endforeach
            @foreach ($rows as $row)
                <div class="small text-truncate">{{ $row['name'] }}</div>
                @foreach ($dates as $date)
                    @php $day = $row['days'][$date] ?? null; @endphp
                    <span class="sk sk-{{ $day['code'] ?? 'libur' }} {{ $date === $todayStr ? 'today' : '' }}" title="{{ $day['tip'] ?? \Carbon\Carbon::parse($date)->format('d/m').': tidak ada jadwal' }}"></span>
                @endforeach
            @endforeach
        </div>
    </div>
@endif
