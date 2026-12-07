<form method="POST" action="{{ route('jadwal.salin') }}" class="d-flex flex-wrap gap-2 align-items-end px-3 py-2 border-bottom bg-light">
    @csrf
    <div>
        <label class="form-label small mb-0" for="sumber">Salin jadwal 7 hari mulai tanggal</label>
        <input type="date" id="sumber" name="sumber" class="form-control form-control-sm" required>
    </div>
    <button class="btn btn-sm btn-outline-primary">Salin ke Minggu Berikutnya</button>
</form>
