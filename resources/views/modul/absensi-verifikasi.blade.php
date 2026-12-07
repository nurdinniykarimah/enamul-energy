@if (auth()->user()->accessTo('pemantauan-absensi') === 'verifikasi')
    <form method="POST" action="{{ route('absensi.verifikasi-massal') }}" class="d-flex flex-wrap gap-2 align-items-end px-3 py-2 border-bottom bg-light">
        @csrf
        <div>
            <label class="form-label small mb-0" for="tglVerif">Verifikasi semua absensi lengkap dan normal pada tanggal</label>
            <input type="date" id="tglVerif" name="tanggal" value="{{ $date ?: today()->toDateString() }}" class="form-control form-control-sm" required>
        </div>
        <button class="btn btn-sm btn-success">Verifikasi Semua</button>
        <span class="small text-secondary">Pengecualian GPS dan pulang awal tetap diperiksa satu per satu.</span>
    </form>
@endif
