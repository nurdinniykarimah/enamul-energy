@extends('layouts.app')

@section('title', $page['title'])

@section('content')
    @include('partials.page-header')

    @if ($module && $module->listPartial())
        @include($module->listPartial())
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex flex-wrap gap-2 align-items-center">
            @if ($paginator)
                <form method="GET" action="{{ route($slug) }}" class="d-flex flex-wrap gap-2">
                    <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm w-auto" placeholder="Cari..." aria-label="Cari">
                    @if ($hasDate)
                        <input type="date" name="tanggal" value="{{ $date }}" class="form-control form-control-sm w-auto" aria-label="Filter tanggal">
                    @endif
                    <button class="btn btn-sm btn-outline-primary">Terapkan</button>
                    <a href="{{ route($slug) }}" class="btn btn-sm btn-light">Reset</a>
                </form>
            @endif

            <div class="ms-auto d-flex gap-2 align-items-center">
                <span class="badge text-bg-light border">Akses: {{ ucfirst($access) }}</span>
                @if ($canCreate)
                    <a href="{{ route('form.create', $slug) }}" class="btn btn-sm btn-primary">{{ $module->createLabel() }}</a>
                @endif
            </div>
        </div>

        @php $hasActions = $module && collect($rowActions)->flatten(1)->isNotEmpty(); @endphp

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        @foreach ($page['columns'] as $column)
                            <th scope="col" class="text-nowrap">{{ $column }}</th>
                        @endforeach
                        @if ($hasActions)<th scope="col" class="text-end">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $i => $row)
                        <tr>
                            @foreach ($page['columns'] as $c => $column)
                                @php $cell = $row[$c] ?? '-'; $badge = is_string($cell) ? \App\Support\Labels::badge($cell) : null; @endphp
                                <td>@if ($badge)<span class="badge text-bg-{{ $badge }}">{{ $cell }}</span>@else{{ $cell }}@endif</td>
                            @endforeach
                            @if ($hasActions)
                                <td class="text-end text-nowrap">
                                    @foreach ($rowActions[$i] ?? [] as $a)
                                        @if ($a['type'] === 'link')
                                            <a href="{{ $a['url'] }}" @if ($a['blank'] ?? false) target="_blank" rel="noopener" @endif class="btn btn-sm btn-outline-primary">{{ $a['label'] }}</a>
                                        @else
                                            <button type="button" class="btn btn-sm btn-{{ $a['style'] }}" data-bs-toggle="modal" data-bs-target="#modalAksi"
                                                data-action="{{ route('aksi', [$slug, $records[$i]->id, $a['key']]) }}"
                                                data-title="{{ $a['label'] }}" data-note="{{ $a['note'] }}" data-confirm="{{ $a['confirm'] ?? '' }}">{{ $a['label'] }}</button>
                                        @endif
                                    @endforeach
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($page['columns']) + ($hasActions ? 1 : 0) }}" class="text-center text-secondary py-5">Belum ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($paginator && $paginator->hasPages())
            <div class="card-footer bg-white">{{ $paginator->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>

    @if ($hasActions)
        <div class="modal fade" id="modalAksi" tabindex="-1" aria-labelledby="judulAksi" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" id="formAksi" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="judulAksi">Konfirmasi</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p id="aksiKonfirmasi" class="mb-2 d-none"></p>
                        <div id="aksiCatatan" class="d-none">
                            <label for="aksiNote" class="form-label"><span id="aksiLabel">Catatan</span></label>
                            <textarea id="aksiNote" name="note" rows="3" maxlength="500" class="form-control"></textarea>
                        </div>
                        <div id="aksiAktual" class="d-none row g-2 mb-2">
                            <div class="col-4"><label class="form-label" for="aStart">Mulai aktual</label><input type="time" id="aStart" name="actual_start" class="form-control" disabled></div>
                            <div class="col-4"><label class="form-label" for="aEnd">Selesai aktual</label><input type="time" id="aEnd" name="actual_end" class="form-control" disabled></div>
                            <div class="col-4"><label class="form-label" for="aBreak">Istirahat (menit)</label><input type="number" min="0" max="600" id="aBreak" name="actual_break_minutes" value="0" class="form-control" disabled></div>
                        </div>
                        <p id="aksiPolos" class="mb-0 d-none">Lanjutkan tindakan ini?</p>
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
                var b = event.relatedTarget, note = b.dataset.note, confirmText = b.dataset.confirm;
                document.getElementById('formAksi').action = b.dataset.action;
                document.getElementById('judulAksi').textContent = b.dataset.title;
                var ta = document.getElementById('aksiNote');
                ta.value = ''; ta.required = note === 'required';
                document.getElementById('aksiCatatan').classList.toggle('d-none', note === 'none');
                document.getElementById('aksiLabel').textContent = note === 'required' ? 'Alasan/catatan (wajib)' : 'Catatan (opsional)';
                var c = document.getElementById('aksiKonfirmasi');
                c.textContent = confirmText; c.classList.toggle('d-none', !confirmText);
                var aktual = b.dataset.action.endsWith('/aktual');
                document.getElementById('aksiAktual').classList.toggle('d-none', !aktual);
                ['aStart', 'aEnd', 'aBreak'].forEach(function (id) { var el = document.getElementById(id); el.disabled = !aktual; el.required = aktual && id !== 'aBreak'; });
                document.getElementById('aksiPolos').classList.toggle('d-none', note !== 'none' || !!confirmText);
            });
        </script>
    @endif
@endsection
