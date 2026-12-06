import 'bootstrap';

// Jam di halaman absensi berjalan dari waktu server, bukan jam perangkat.
const jam = document.getElementById('jamServer');

if (jam) {
    const awal = Number(jam.dataset.waktu);
    const mulai = performance.now();
    const format = new Intl.DateTimeFormat('en-GB', {
        hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false, timeZone: 'Asia/Jakarta',
    });

    setInterval(() => {
        jam.textContent = format.format(new Date(awal + performance.now() - mulai));
    }, 1000);
}
