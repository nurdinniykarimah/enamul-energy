# Tahap 1-3: tampilan, tanggal streak, foto bukti pengerjaan

Pasang (PowerShell, di folder project): ekstrak ZIP dengan timpa, lalu
```
Expand-Archive -Path "$env:USERPROFILE\Downloads\tahap-3-foto-bukti.zip" -DestinationPath . -Force
php artisan optimize:clear
php artisan migrate
npm run build
php artisan test
```
Ganti gambar: lihat public/images/CARA-GANTI-GAMBAR.txt (cukup salin logo.png, hero-login.jpg, banner-dashboard.jpg ke public/images).

Foto bukti pengerjaan (menu Operasional > Bukti Pengerjaan):
- Karyawan/Leader: setelah check-in dan sebelum check-out, unggah foto (kamera di HP) sekali tiap jam; maks. 3 foto per jam; hanya untuk jam yang sedang berjalan.
- Supervisor, Direktur, Admin: melihat kepatuhan per jam dan galeri foto (Supervisor/Leader hanya tim sendiri).
- Admin/Direktur dapat mengaktifkan/nonaktifkan dan mengubah interval di Pengaturan.
- Foto disimpan privat (storage/app/private/bukti-kerja), hanya bisa dibuka lewat login sesuai hak akses.
- Catatan: fitur ini di luar Spesifikasi v1.1 dan tidak memengaruhi absensi maupun gaji. Foto tidak memakai GPS/QR. Mohon konfirmasi ke dosen/pemilik proyek bila perlu.
