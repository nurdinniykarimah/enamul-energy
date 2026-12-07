<div class="mt-3">
    <button type="button" class="btn btn-sm btn-outline-secondary" id="btnLokasi">Gunakan lokasi saya sekarang</button>
    <span class="small text-secondary ms-2" id="infoLokasi">Mengisi latitude dan longitude dari GPS perangkat ini (perlu izin lokasi).</span>
</div>
<script>
    document.getElementById('btnLokasi').addEventListener('click', function () {
        var info = document.getElementById('infoLokasi');
        if (!navigator.geolocation) { info.textContent = 'Browser tidak mendukung GPS.'; return; }
        info.textContent = 'Mengambil lokasi...';
        navigator.geolocation.getCurrentPosition(function (p) {
            document.getElementById('f_latitude').value = p.coords.latitude.toFixed(7);
            document.getElementById('f_longitude').value = p.coords.longitude.toFixed(7);
            info.textContent = 'Terisi (akurasi sekitar ' + Math.round(p.coords.accuracy) + ' m).';
        }, function () { info.textContent = 'Lokasi tidak dapat diambil. Isi koordinat secara manual.'; }, { enableHighAccuracy: true, timeout: 15000 });
    });
</script>
