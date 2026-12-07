@extends('layouts.app')

@section('title', $page['title'])

@section('content')
    @include('partials.page-header')

    @unless ($enabled)
        <div class="alert alert-secondary">Fitur foto bukti pengerjaan sedang dinonaktifkan di Pengaturan.</div>
    @endunless

    @if ($enabled && auth()->user()->accessTo('bukti-kerja') === 'ajukan')
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold d-flex align-items-center gap-2">{!! \App\Support\Icon::svg('camera', 18) !!} Unggah foto jam ini</div>
            <div class="card-body">
                @if (! $active)
                    <p class="text-secondary mb-0">Anda belum check-in atau sudah check-out. Foto dapat diunggah setelah check-in, selama shift berjalan, satu kali setiap {{ $interval }} menit.</p>
                @else
                    <p class="mb-3">Shift <strong>{{ $active->shift_name }}</strong> di <strong>{{ $active->location }}</strong>, check-in {{ substr($active->check_in_at, 11, 5) }}.
                        @if ($current !== null) Sekarang <strong>jam ke-{{ $current + 1 }}</strong>. @endif</p>

                    <form method="POST" action="{{ route('bukti-kerja.simpan') }}" enctype="multipart/form-data" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-md-5">
                            <label class="form-label" for="foto">Foto pekerjaan</label>
                            <input type="file" id="foto" name="foto" accept="image/*" capture="environment" class="form-control" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="note">Keterangan (opsional)</label>
                            <input type="text" id="note" name="note" maxlength="200" class="form-control" placeholder="Contoh: pembersihan area B selesai">
                        </div>
                        <div class="col-md-2"><button class="btn btn-primary w-100">Unggah</button></div>
                        <div class="col-12 form-text">JPG/PNG/WEBP, maks. 5 MB, hingga {{ $max }} foto per jam. Waktu unggah dicatat server dan tidak dapat diubah.</div>
                    </form>

                    <hr>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($plan as $s)
                            @php
                                $cls = $s['count'] > 0 ? 'success' : ($s['state'] === 'selesai' ? 'danger' : ($s['state'] === 'berjalan' ? 'primary' : 'secondary'));
                                $txt = $s['count'] > 0 ? $s['count'].' foto' : ($s['state'] === 'selesai' ? 'Terlewat' : ($s['state'] === 'berjalan' ? 'Sekarang' : 'Belum'));
                            @endphp
                            <div class="border rounded px-2 py-1 small text-center">
                                <div class="text-secondary">Jam {{ $s['index'] + 1 }}</div>
                                <div class="text-secondary" style="font-size:.7rem">{{ $s['from']->format('H:i') }}-{{ $s['to']->format('H:i') }}</div>
                                <span class="badge text-bg-{{ $cls }}">{{ $txt }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-3">
        <form method="GET" action="{{ route('bukti-kerja') }}" class="card-body d-flex flex-wrap gap-2">
            <input type="date" name="tanggal" value="{{ $date }}" class="form-control form-control-sm w-auto" aria-label="Tanggal">
            <input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm w-auto" placeholder="Cari nama atau lokasi" aria-label="Cari">
            <button class="btn btn-sm btn-outline-primary">Tampilkan</button>
        </form>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white fw-semibold">Kepatuhan foto per jam - {{ \Carbon\Carbon::parse($date)->translatedFormat('d F Y') }}</div>
        <div class="table-responsive">
            <table class="table align-middle mb-0 small">
                <thead class="table-light"><tr><th>Karyawan</th><th>Lokasi</th><th>Check-in</th><th>Foto terkumpul</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($summary as $r)
                        @php $ok = $r->required === 0 || $r->done >= $r->required; @endphp
                        <tr>
                            <td>{{ $r->name }}</td><td>{{ $r->location }}</td><td>{{ $r->check_in }}</td>
                            <td>{{ $r->done }} / {{ $r->required }} jam</td>
                            <td><span class="badge text-bg-{{ $ok ? 'success' : ($r->done > 0 ? 'warning' : 'danger') }}">{{ $ok ? 'Lengkap' : ($r->done > 0 ? 'Sebagian' : 'Belum ada') }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-4">Tidak ada absensi pada tanggal ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">Galeri foto</div>
        <div class="card-body">
            <div class="row g-3">
                @forelse ($photos as $p)
                    <div class="col-6 col-md-4 col-xl-3">
                        <div class="border rounded overflow-hidden h-100">
                            <a href="{{ route('bukti-kerja.foto', $p->id) }}" target="_blank" rel="noopener">
                                <img src="{{ route('bukti-kerja.foto', $p->id) }}" alt="Foto bukti {{ $p->name }} jam ke-{{ $p->slot_index + 1 }}" loading="lazy" class="w-100" style="aspect-ratio:4/3;object-fit:cover" onerror="this.onerror=null;this.src='{{ \App\Support\Img::url('foto') }}'">
                            </a>
                            <div class="p-2 small">
                                <div class="fw-semibold text-truncate">{{ $p->name }}</div>
                                <div class="text-secondary">{{ $p->location }} - jam ke-{{ $p->slot_index + 1 }}</div>
                                <div class="text-secondary">{{ \Carbon\Carbon::parse($p->taken_at)->format('d/m/Y H:i') }}</div>
                                @if ($p->note)<div class="mt-1">{{ $p->note }}</div>@endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center text-secondary py-4">Belum ada foto pada tanggal ini.</div>
                @endforelse
            </div>
        </div>
        @if ($photos->hasPages())<div class="card-footer bg-white">{{ $photos->links('pagination::bootstrap-5') }}</div>@endif
    </div>
@endsection
