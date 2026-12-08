@extends('layouts.app')

@section('title', $page['title'])

@section('content')
    @include('partials.page-header')

    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <form method="GET" action="{{ route('klien-lokasi') }}" class="d-flex flex-wrap gap-2 flex-grow-1">
            <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" style="max-width: 340px" placeholder="Cari klien, kode, atau lokasi..." aria-label="Cari klien atau lokasi">
            <button class="btn btn-sm btn-outline-primary">Cari</button>
            @if ($search !== '')
                <a href="{{ route('klien-lokasi') }}" class="btn btn-sm btn-light">Reset</a>
            @endif
        </form>

        @if ($canManage)
            <div class="d-flex flex-wrap gap-2 ms-auto">
                <a href="{{ route('form.create', 'klien') }}" class="btn btn-sm btn-primary">+ Tambah Klien</a>
                <a href="{{ route('form.create', 'lokasi') }}" class="btn btn-sm btn-outline-primary">+ Tambah Lokasi</a>
            </div>
        @endif
    </div>

    <div class="d-flex flex-wrap gap-2 mb-3">
        <span class="badge text-bg-light border">{{ $clients->count() }} klien</span>
        <span class="badge text-bg-light border">{{ $locationsByClient->flatten(1)->count() }} lokasi penempatan</span>
    </div>

    @forelse ($clients as $client)
        @php $clientLocations = $locationsByClient->get($client->id, collect()); @endphp
        <section class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white d-flex flex-wrap align-items-start justify-content-between gap-2 py-3">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <h2 class="h6 mb-0">{{ $client->name }}</h2>
                        <span class="badge text-bg-{{ $client->is_active ? 'success' : 'secondary' }}">{{ $client->is_active ? 'Klien Aktif' : 'Klien Nonaktif' }}</span>
                    </div>
                    <div class="small text-secondary">
                        {{ $client->code }} <span class="mx-1">·</span> {{ $client->type }}
                        <span class="mx-1">·</span> {{ $clientLocations->count() }} lokasi
                    </div>
                    @if ($showClientContacts)
                        <div class="small text-secondary mt-1">
                            @if ($client->contact_name) PIC: {{ $client->contact_name }} @endif
                            @if ($client->contact_phone) <span class="mx-1">·</span> {{ $client->contact_phone }} @endif
                        </div>
                        @if ($client->address)
                            <div class="small text-secondary mt-1">{{ $client->address }}</div>
                        @endif
                    @endif
                </div>

                @if ($canManage)
                    <div class="d-flex flex-wrap gap-1">
                        <a href="{{ route('form.edit', ['klien', $client->id]) }}" class="btn btn-sm btn-outline-primary">Ubah Klien</a>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalAksi"
                            data-action="{{ route('aksi', ['klien', $client->id, 'toggle']) }}"
                            data-title="{{ $client->is_active ? 'Nonaktifkan Klien' : 'Aktifkan Klien' }}"
                            data-note="none"
                            data-confirm="{{ $client->is_active ? 'Klien dinonaktifkan. Data lokasi dan riwayat operasional tetap tersimpan.' : 'Aktifkan kembali klien ini?' }}">
                            {{ $client->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                    </div>
                @endif
            </div>

            <div class="card-body p-0">
                <div class="px-3 py-2 bg-light border-bottom small fw-semibold">Lokasi Penempatan</div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-nowrap">Kode</th>
                                <th>Nama Lokasi</th>
                                <th>Alamat</th>
                                <th>PIC Lokasi</th>
                                <th>Leader Lapangan</th>
                                <th>Supervisor Lapangan</th>
                                <th>Koordinat / Radius</th>
                                <th>Status</th>
                                @if ($canManage)<th class="text-end">Aksi</th>@endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($clientLocations as $location)
                                <tr>
                                    <td class="text-nowrap">{{ $location->code }}</td>
                                    <td class="fw-semibold">{{ $location->name }}</td>
                                    <td class="small">{{ $location->address ?: '-' }}</td>
                                    <td>{{ $location->contact_name ?: '-' }}</td>
                                    @php $managers = $managersByLocation->get($location->id); @endphp
                                    <td>{{ $managers?->leader_name ?? 'Belum ditetapkan' }}</td>
                                    <td>{{ $managers?->supervisor_name ?? 'Belum ditetapkan' }}</td>
                                    <td class="small text-nowrap">
                                        @if ($location->latitude !== null && $location->longitude !== null)
                                            {{ number_format((float) $location->latitude, 5, '.', '') }}, {{ number_format((float) $location->longitude, 5, '.', '') }}
                                            <div class="text-secondary">Radius {{ number_format((int) $location->radius_m) }} m</div>
                                        @else
                                            <span class="text-secondary">Belum diatur</span>
                                        @endif
                                    </td>
                                    <td><span class="badge text-bg-{{ $location->is_active ? 'success' : 'secondary' }}">{{ $location->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                    @if ($canManage)
                                        <td class="text-end text-nowrap">
                                            <a href="{{ route('form.edit', ['lokasi', $location->id]) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalAksi"
                                                data-action="{{ route('aksi', ['lokasi', $location->id, 'toggle']) }}"
                                                data-title="{{ $location->is_active ? 'Nonaktifkan Lokasi' : 'Aktifkan Lokasi' }}"
                                                data-note="none"
                                                data-confirm="{{ $location->is_active ? 'Lokasi dinonaktifkan. Data penempatan dan absensi tetap tersimpan.' : 'Aktifkan kembali lokasi ini?' }}">
                                                {{ $location->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr><td colspan="{{ $canManage ? 9 : 8 }}" class="text-center text-secondary py-4">Belum ada lokasi untuk klien ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @empty
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <div class="fw-semibold">Belum ada data klien atau lokasi.</div>
                <p class="small text-secondary mb-0">Data klien dan lokasi yang dapat Anda lihat akan muncul di halaman ini.</p>
            </div>
        </div>
    @endforelse

    @if ($canManage)
        <div class="modal fade" id="modalAksi" tabindex="-1" aria-labelledby="judulAksi" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" id="formAksi" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="judulAksi">Konfirmasi</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p id="aksiKonfirmasi" class="mb-0"></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Lanjutkan</button>
                    </div>
                </form>
            </div>
        </div>
        <script>
            document.getElementById('modalAksi').addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                document.getElementById('formAksi').action = button.dataset.action;
                document.getElementById('judulAksi').textContent = button.dataset.title;
                document.getElementById('aksiKonfirmasi').textContent = button.dataset.confirm || 'Lanjutkan tindakan ini?';
            });
        </script>
    @endif
@endsection
