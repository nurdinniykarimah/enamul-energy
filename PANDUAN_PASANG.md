# Pembaruan Demo-Ready (tambahan di atas pembaruan-spesifikasi-v11)

## Isi pembaruan
1. Check-in/check-out aktif (jendela waktu dari Pengaturan, GPS geofence, pengecualian + alasan, pulang awal).
2. Grafik batang diganti streak kehadiran: hijau = hadir, kuning = sakit/izin/cuti, merah = tanpa keterangan.
3. Formulir/tombol aktif: Klien, Lokasi (tombol GPS), Penempatan, Jadwal (template, salin minggu), Koreksi, Izin/Cuti, Pengganti, Lembur, Transport Back-up, Verifikasi absensi, Pengaturan, Template Shift.
4. Register `/daftar`: akun aktif setelah disetujui Administrasi (kartu persetujuan di halaman Pengguna).
5. Penggajian: Profil Gaji, Tarif Transport, periode, hitung, ajukan, persetujuan Direktur, bayar, buka ulang, slip (cetak), ekspor CSV, Slip Saya.
6. Laporan nyata (tampil, CSV, cetak); Komisaris hanya melihat ringkasan agregat.
7. Notifikasi di topbar, dashboard dengan panel "Perlu Tindakan".

## Cara pasang (PowerShell, di folder project)
```
cd $env:USERPROFILE\Herd\enamul-energy
robocopy . ..\enamul-energy-cadangan /E /XD node_modules vendor .git storage
Expand-Archive -Path "$env:USERPROFILE\Downloads\pembaruan-demo-siap.zip" -DestinationPath . -Force
php artisan optimize:clear
php artisan migrate
npm run build
php artisan test
```
`migrate` hanya menambah kolom/tabel baru (tidak menghapus data). Bila `php artisan test` gagal, kirim hasilnya ke saya.

## Agar GPS berfungsi
Browser hanya mengizinkan GPS di HTTPS: `herd secure enamul-energy`, lalu buka https://enamul-energy.test.
Koordinat lokasi: menu Lokasi Penempatan > Ubah > "Gunakan lokasi saya sekarang", atau isi semua lokasi sekaligus saat demo:
`php artisan lokasi:koordinat -6.2088 106.8456 --radius=200` (ganti dengan koordinat Anda).
Tanpa koordinat/GPS, absensi tetap bisa lewat jalur pengecualian (menunggu verifikasi Supervisor).

## Data gaji
Sistem tidak mengarang nominal. Untuk demo saja (opsional, local): `php artisan gaji:contoh --yes` mengisi profil gaji dan tarif transport NILAI CONTOH. Ganti dengan data resmi lewat menu Profil Gaji dan Komponen & Aturan Gaji.

## Akun demo
`php artisan akun:demo` (satu akun per peran, @example.test).

## Alur uji cepat
1. Login Admin > Lokasi > isi koordinat; Jadwal > buat jadwal hari ini untuk karyawan.
2. Login Karyawan > Absensi Saya > Check-in (izinkan lokasi) > Check-out.
3. Login Supervisor > Pemantauan Absensi > Verifikasi.
4. Karyawan ajukan Izin > Leader/Supervisor setujui. Lembur: Admin/Leader ajukan > karyawan terima > Supervisor setujui > catat jam aktual > verifikasi.
5. Keuangan: Profil Gaji, Tarif Transport > Penggajian > Buat Periode > Hitung > Ajukan. Direktur: Setujui. Keuangan: Tandai Dibayar. Karyawan: Slip Saya.
6. Buka `/daftar` di jendela privat > Admin setujui di Pengguna & Hak Akses.

## Catatan jujur
- Kode ini ditulis tanpa menjalankan aplikasi Laravel (hanya cek sintaks PHP). Mohon jalankan `php artisan test` dan uji alur di atas; laporkan error apa pun.
- Konflik spesifikasi: v1.1 melarang registrasi publik; diikuti permintaan Anda (akun aktif setelah disetujui Admin).
- Izin/sakit tanpa pengganti belum punya aturan potongan di spesifikasi: tidak dipotong dan diberi peringatan di payroll.
- Belum ada: kontrak klien, impor/ekspor karyawan, manajemen dokumen, ekspor XLSX/PDF asli (CSV dan halaman cetak tersedia).
